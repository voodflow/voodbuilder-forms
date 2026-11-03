<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Voodflow\Vforms\Models\Form;

/**
 * Helpers for deleting non-canonical form translations in a group.
 */
final class FormTranslationGroupDeletion
{
    /** @return Collection<int, Form> */
    public static function groupMembers(Form $record): Collection
    {
        if (blank($record->translation_group_id)) {
            return collect([$record]);
        }

        return Form::query()
            ->where('translation_group_id', $record->translation_group_id)
            ->orderBy('locale')
            ->get();
    }

    public static function canonicalMember(Form $record): Form
    {
        return self::groupMembers($record)->sortBy('id')->firstOrFail();
    }

    public static function isCanonical(Form $record): bool
    {
        return self::canonicalMember($record)->is($record);
    }

    /** @return Collection<int, Form> */
    public static function deletableMembers(Form $record): Collection
    {
        $canonicalId = self::canonicalMember($record)->getKey();

        return self::groupMembers($record)
            ->reject(fn (Form $member): bool => $member->getKey() === $canonicalId)
            ->values();
    }

    public static function hasDeletableTranslations(Form $record): bool
    {
        return self::deletableMembers($record)->isNotEmpty();
    }

    /**
     * @return array<string, string> id => label
     */
    public static function selectableOptions(Form $record, callable $labelBuilder): array
    {
        return self::deletableMembers($record)
            ->mapWithKeys(function (Form $member) use ($labelBuilder): array {
                return [(string) $member->getKey() => $labelBuilder($member)];
            })
            ->all();
    }

    /**
     * @param  list<string>  $ids
     * @return list<string>
     */
    public static function deleteByIds(array $ids): array
    {
        $deleted = [];

        foreach ($ids as $id) {
            $member = Form::query()->find($id);

            if (! $member instanceof Form) {
                continue;
            }

            if (self::isCanonical($member)) {
                continue;
            }

            self::forceDeleteMember($member);
            $deleted[] = (string) $member->getKey();
        }

        return $deleted;
    }

    /**
     * Hard-delete a member without firing model events.
     *
     * Laravel ships `deleteQuietly()` (a soft delete) but no `forceDeleteQuietly()`,
     * and `forceDelete()` only exists on models using SoftDeletes. A bulk force
     * delete on the model's own query is the quiet equivalent for both cases:
     * it bypasses events and scopes and always removes the row.
     */
    protected static function forceDeleteMember(Model $member): void
    {
        $member->newModelQuery()
            ->whereKey($member->getKey())
            ->forceDelete();
    }

    public static function localeLabel(Model $record): string
    {
        $locale = (string) $record->getAttribute('locale');

        return FormPublicLocale::options()[$locale] ?? strtoupper($locale);
    }

    /**
     * @param  Collection<int, Form>  $records
     */
    public static function localeList(Collection $records): string
    {
        return $records
            ->map(fn (Form $record): string => self::localeLabel($record))
            ->implode(', ');
    }
}

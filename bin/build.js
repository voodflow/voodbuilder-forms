import esbuild from 'esbuild'
import { mkdirSync } from 'node:fs'

const isDev = process.argv.includes('--dev')

mkdirSync('./resources/dist', { recursive: true })

async function compile(options) {
    const context = await esbuild.context(options)

    if (isDev) {
        await context.watch()
    } else {
        await context.rebuild()
        await context.dispose()
    }
}

const defaultOptions = {
    define: {
        'process.env.NODE_ENV': isDev ? `'development'` : `'production'`,
        'import.meta.env': '{}',
    },
    bundle: true,
    mainFields: ['module', 'main'],
    platform: 'browser',
    sourcemap: isDev ? 'inline' : false,
    sourcesContent: isDev,
    treeShaking: true,
    target: ['es2020'],
    minify: !isDev,
    loader: {
        '.js': 'jsx',
        '.jsx': 'jsx',
        '.css': 'css',
    },
    plugins: [{
        name: 'watchPlugin',
        setup(build) {
            build.onStart(() => {
                console.log(`Build started: ${build.initialOptions.outfile}`)
            })
            build.onEnd((result) => {
                if (result.errors.length > 0) {
                    console.log(`Build failed:`, result.errors)
                } else {
                    console.log(`Build finished: ${build.initialOptions.outfile}`)
                }
            })
        },
    }],
}

await compile({
    ...defaultOptions,
    entryPoints: ['./resources/js/checks-flow/index.jsx'],
    outfile: './resources/dist/checks-flow.js',
})

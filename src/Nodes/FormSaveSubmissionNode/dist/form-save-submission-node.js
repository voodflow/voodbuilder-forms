var require=function(m){if(m==="react")return window.React;if(m==="react-dom")return window.ReactDOM;if(m==="reactflow"||m==="@xyflow/react")return window.ReactFlow;throw new Error("Module "+m+" not found")};
var VoodflowNode_FormSaveSubmissionNode=(function(){
  var React=require("react");
  var RF=require("@xyflow/react");
  function Node(props){
    var d=props.data||{};
    var label=(d.config&&d.config.label)||d.label||"FormSaveSubmissionNode";
    return React.createElement("div",{className:"voodflow-node rounded-lg border border-slate-300 bg-white shadow-sm min-w-[200px]"},
      React.createElement(RF.Handle,{type:"target",position:RF.Position.Left,className:"!bg-slate-400"}),
      React.createElement("div",{className:"px-3 py-2 text-sm font-medium text-slate-800"},label),
      React.createElement("div",{className:"px-3 pb-2 text-xs text-slate-500"},"Forms plugin node"),
      React.createElement(RF.Handle,{type:"source",position:RF.Position.Right,id:"true",className:"!bg-emerald-500",style:{top:"35%"}}),
      React.createElement(RF.Handle,{type:"source",position:RF.Position.Right,id:"false",className:"!bg-rose-500",style:{top:"65%"}}),
      React.createElement(RF.Handle,{type:"source",position:RF.Position.Right,className:"!bg-sky-500",style:{top:"50%"}})
    );
  }
  return {default:Node};
})();

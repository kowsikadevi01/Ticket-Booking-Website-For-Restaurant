if (typeof chartLabels !== "undefined" && typeof chartValues !== "undefined") {
  new Chart(document.getElementById('workflowChart'), {
    type:'bar',
    data:{
      labels: chartLabels,
      datasets:[{data: chartValues, backgroundColor:['#f39c12','#3498db','#2ecc71']}]
    },
    options:{plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}}}
  });
}

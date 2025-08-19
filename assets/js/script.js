// /assets/js/script.js

/**
 * Draws a bar chart on a canvas element.
 * This is a vanilla JS implementation for drawing simple charts.
 * @param {string} canvasId The ID of the canvas element.
 * @param {string[]} labels Array of labels for the X-axis.
 * @param {number[]} data Array of numerical data for the bars.
 * @param {string} dataLabel The label for the data being presented.
 */
function drawBarChart(canvasId, labels, data, dataLabel) {
    const canvas = document.getElementById(canvasId);
    if (!canvas || !canvas.getContext) return;
    const ctx = canvas.getContext('2d');

    const padding = 60;
    const chartWidth = canvas.width - 2 * padding;
    const chartHeight = canvas.height - 2 * padding;
    const barWidth = chartWidth / (data.length * 2);
    const maxValue = Math.max(...data, 0);

    // Clear canvas
    ctx.clearRect(0, 0, canvas.width, canvas.height);

    // Draw Title
    ctx.fillStyle = '#2c3e50';
    ctx.font = 'bold 16px Arial';
    ctx.textAlign = 'center';
    ctx.fillText(dataLabel, canvas.width / 2, padding / 2);

    // Draw Axes
    ctx.strokeStyle = '#bdc3c7';
    ctx.lineWidth = 1;
    ctx.beginPath();
    ctx.moveTo(padding, padding);
    ctx.lineTo(padding, canvas.height - padding); // Y-axis
    ctx.lineTo(canvas.width - padding, canvas.height - padding); // X-axis
    ctx.stroke();

    // Draw Bars
    data.forEach((value, i) => {
        const barHeight = (value / maxValue) * chartHeight;
        const x = padding + i * (chartWidth / data.length) + (chartWidth / data.length - barWidth) / 2;
        const y = canvas.height - padding - barHeight;

        ctx.fillStyle = '#3498db';
        ctx.fillRect(x, y, barWidth, barHeight);

        // Draw X-axis labels
        ctx.save();
        ctx.translate(x + barWidth / 2, canvas.height - padding + 15);
        ctx.rotate(-Math.PI / 6);
        ctx.fillStyle = '#333';
        ctx.textAlign = 'right';
        ctx.font = '12px Arial';
        ctx.fillText(labels[i], 0, 0);
        ctx.restore();
    });

    // Draw Y-axis labels
    ctx.textAlign = 'right';
    ctx.fillStyle = '#555';
    for (let i = 0; i <= 5; i++) {
        const value = Math.round((maxValue / 5) * i);
        const y = canvas.height - padding - (value / maxValue) * chartHeight;
        ctx.fillText(value, padding - 10, y + 4);
    }
}

/**
 * Draws a line chart on a canvas element.
 * @param {string} canvasId The ID of the canvas element.
 * @param {string[]} labels Array of labels for the X-axis.
 * @param {number[]} data Array of numerical data for the points.
 * @param {string} dataLabel The label for the data being presented.
 */
function drawLineChart(canvasId, labels, data, dataLabel) {
    const canvas = document.getElementById(canvasId);
    if (!canvas || !canvas.getContext) return;
    const ctx = canvas.getContext('2d');

    const padding = 60;
    const chartWidth = canvas.width - 2 * padding;
    const chartHeight = canvas.height - 2 * padding;
    const maxValue = Math.max(...data, 0);

    // Clear canvas
    ctx.clearRect(0, 0, canvas.width, canvas.height);

    // Draw Title
    ctx.fillStyle = '#2c3e50';
    ctx.font = 'bold 16px Arial';
    ctx.textAlign = 'center';
    ctx.fillText(dataLabel, canvas.width / 2, padding / 2);

    // Draw Axes
    ctx.strokeStyle = '#bdc3c7';
    ctx.lineWidth = 1;
    ctx.beginPath();
    ctx.moveTo(padding, padding);
    ctx.lineTo(padding, canvas.height - padding);
    ctx.lineTo(canvas.width - padding, canvas.height - padding);
    ctx.stroke();

    // Draw Line
    ctx.strokeStyle = '#e74c3c';
    ctx.lineWidth = 3;
    ctx.beginPath();
    data.forEach((value, i) => {
        const x = padding + i * (chartWidth / (data.length - 1));
        const y = canvas.height - padding - (value / maxValue) * chartHeight;
        if (i === 0) {
            ctx.moveTo(x, y);
        } else {
            ctx.lineTo(x, y);
        }
    });
    ctx.stroke();

    // Draw Points
    ctx.fillStyle = '#c0392b';
    data.forEach((value, i) => {
        const x = padding + i * (chartWidth / (data.length - 1));
        const y = canvas.height - padding - (value / maxValue) * chartHeight;
        ctx.beginPath();
        ctx.arc(x, y, 4, 0, 2 * Math.PI);
        ctx.fill();
    });

    // Draw X-axis labels
    ctx.fillStyle = '#333';
    ctx.textAlign = 'center';
    labels.forEach((label, i) => {
        const x = padding + i * (chartWidth / (labels.length - 1));
        ctx.fillText(label, x, canvas.height - padding + 25);
    });

    // Draw Y-axis labels
    ctx.textAlign = 'right';
    ctx.fillStyle = '#555';
    for (let i = 0; i <= 5; i++) {
        const value = Math.round((maxValue / 5) * i);
        const y = canvas.height - padding - (value / maxValue) * chartHeight;
        ctx.fillText(value, padding - 10, y + 4);
    }
}

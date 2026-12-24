import { init, use } from 'echarts/core';
import { BarChart } from 'echarts/charts';
import { GridComponent, TooltipComponent } from 'echarts/components';
import { CanvasRenderer } from 'echarts/renderers';

use([BarChart, GridComponent, TooltipComponent, CanvasRenderer]);

export async function attachMonitor(root) {
    const config = root.querySelector('script');
    const surface = root.querySelector('[data-chart-surface]');
    const { labels, stacked, series } = JSON.parse(config.textContent);
    if (!surface || !labels.length) return;

    await document.fonts.ready;
    if (!root.isConnected) return;

    const theme = getComputedStyle(surface);
    const { fontFamily, fontSize } = theme;
    const token = name => theme.getPropertyValue(name).trim();
    const textStyle = { fontFamily, fontSize: Number.parseFloat(fontSize) };
    const labelWidth = () => Math.round(Math.min(180, surface.clientWidth * .34));
    const categories = labels.map((_, index) => String(index));
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    surface.style.height = Math.max(112, labels.length * 35 + 28) + 'px';
    root.hidden = false;
    const categoryWidth = labelWidth();
    try {
        const chart = init(surface, undefined, { renderer: 'canvas' });
        chart.setOption({
            animation: !motion.matches,
            animationDuration: 205,
            textStyle,
            grid: { left: categoryWidth + 10, right: 20, top: 5, bottom: 29 },
            tooltip: {
                trigger: 'item', renderMode: 'richText', confine: true,
                backgroundColor: token('--surface'), borderColor: token('--edge'), textStyle: { color: token('--text') },
                formatter: ({ dataIndex, seriesName, value }) => labels[dataIndex] + '\n' + seriesName + ' · ' + value,
            },
            xAxis: {
                type: 'value',
                minInterval: 1,
                axisLabel: { color: token('--muted'), ...textStyle },
                splitLine: { lineStyle: { color: token('--line') } },
            },
            yAxis: {
                type: 'category', data: categories, inverse: true,
                axisTick: { show: false }, axisLine: { show: false },
                axisLabel: {
                    color: token('--text'), ...textStyle, width: categoryWidth, overflow: 'truncate',
                    formatter: (key) => labels[Number(key)],
                },
            },
            series: series.map((item) => ({
                name: item.label, type: 'bar', stack: stacked ? 'status' : undefined, barMaxWidth: 21,
                data: item.entries.map((entry) => ({
                    value: entry.count, itemStyle: { color: entry.color, borderRadius: stacked ? 0 : [0, 4, 4, 0] },
                })),
            })),
        });
        chart.on('click', 'series.bar', ({ seriesIndex, dataIndex }) => {
            const url = series[seriesIndex]?.entries[dataIndex]?.url;
            if (url) window.location.assign(url);
        });
        const observer = new ResizeObserver(() => {
            const width = labelWidth();
            chart.resize();
            chart.setOption({ grid: { left: width + 10 }, yAxis: { axisLabel: { width } } });
        });
        observer.observe(surface);
        motion.addEventListener('change', () => chart.setOption({ animation: !motion.matches }));
        root.closest('.monitoring-status')?.classList.add('has-interactive-chart');
        root.dataset.chartReady = '';
    } catch (error) {
        root.hidden = true;
        throw error;
    }
}

import { init, use } from 'echarts/core';
import { BarChart } from 'echarts/charts';
import { GridComponent, TooltipComponent } from 'echarts/components';
import { CanvasRenderer } from 'echarts/renderers';

use([BarChart, GridComponent, TooltipComponent, CanvasRenderer]);

export function attachMonitor(root) {
    const config = root.querySelector('script');
    const surface = root.querySelector('[data-chart-surface]');
    const { labels, stacked, series } = JSON.parse(config.textContent);
    if (!surface || !labels.length) return;

    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    surface.style.height = Math.max(112, labels.length * 35 + 28) + 'px';
    root.hidden = false;
    try {
        const chart = init(surface, undefined, { renderer: 'canvas' });
        chart.setOption({
            animation: !motion.matches,
            animationDuration: 205,
            grid: { left: stacked ? 59 : 78, right: 17, top: 5, bottom: 27 },
            tooltip: { trigger: 'item', renderMode: 'richText', confine: true },
            xAxis: {
                type: 'value',
                minInterval: 1,
                axisLabel: { color: '#3c5145', fontSize: 11 },
                splitLine: { lineStyle: { color: '#d1d9c7' } },
            },
            yAxis: {
                type: 'category', data: labels, inverse: true,
                axisTick: { show: false }, axisLine: { show: false },
                axisLabel: { color: '#18382c', fontSize: 11, width: stacked ? 53 : 71, overflow: 'truncate' },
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
        const observer = new ResizeObserver(() => chart.resize());
        observer.observe(surface);
        motion.addEventListener('change', () => chart.setOption({ animation: !motion.matches }));
        root.closest('.monitoring-status')?.classList.add('has-interactive-chart');
        root.dataset.chartReady = '';
    } catch (error) {
        root.hidden = true;
        throw error;
    }
}

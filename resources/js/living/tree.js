import { init, use } from 'echarts/core';
import { TreeChart } from 'echarts/charts';
import { TooltipComponent } from 'echarts/components';
import { CanvasRenderer } from 'echarts/renderers';

use([TreeChart, TooltipComponent, CanvasRenderer]);

const palette = {
    root: '#18382c',
    branch: '#41694f',
    twig: '#8b6a42',
    leaf: '#60896a',
    fruit: '#961f31',
};

function branches(list) {
    if (!list) return [];
    return [...list.children].filter((item) => item.dataset.kind).map((item) => {
        const { kind, label, note } = item.dataset;
        const content = item.querySelector(':scope > details') ?? item;
        return {
            name: label,
            note,
            href: content.querySelector(':scope > a')?.getAttribute('href'),
            symbol: kind === 'leaf' ? 'diamond' : 'circle',
            symbolSize: kind === 'fruit' ? 13 : 9,
            itemStyle: { color: palette[kind] },
            children: branches(content.querySelector(':scope > ul')),
        };
    });
}

export function attachTree(panel) {
    const surface = panel.querySelector('[data-tree-graphic]');
    const list = panel.querySelector('[data-tree-list]');
    if (!surface || !list) return;

    const activities = branches(list);
    if (activities.length === 0) return;

    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    surface.style.height = Math.min(740, Math.max(290, activities.length * 42 + 92)) + 'px';
    surface.hidden = false;

    const { fontFamily, fontSize } = getComputedStyle(surface);
    const chart = init(surface, undefined, { renderer: 'canvas' });
    const root = {
        name: panel.querySelector('summary strong').textContent,
        itemStyle: { color: palette.root },
        children: activities,
    };
    chart.setOption({
        animation: !motion.matches,
        animationDuration: 210,
        animationDurationUpdate: 190,
        textStyle: { fontFamily, fontSize: Number.parseFloat(fontSize) },
        tooltip: {
            trigger: 'item',
            renderMode: 'richText',
            confine: true,
            formatter: ({ data }) => data.note ? data.name + '\n' + data.note : data.name,
        },
        series: [{
            type: 'tree',
            data: [root],
            initialTreeDepth: 2,
            roam: 'move',
            expandAndCollapse: true,
            left: 40,
            right: '34%',
            top: '9%',
            bottom: '9%',
            symbol: 'circle',
            symbolSize: 12,
            lineStyle: { color: '#8d9d80', width: 1.35, curveness: .49 },
            label: {
                color: '#203c31', position: 'left', distance: 8, width: 94, overflow: 'truncate',
            },
            leaves: { label: { position: 'right', width: 112 } },
        }],
    });
    chart.on('click', 'series.tree', ({ data }) => {
        if (!data.children.length && data.href) window.location.assign(data.href);
    });

    const size = new ResizeObserver(() => {
        if (panel.open && surface.clientWidth) chart.resize();
    });
    size.observe(surface);
    motion.addEventListener('change', () => chart.setOption({ animation: !motion.matches }));
}

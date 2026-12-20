import { createApp } from 'vue';
import ReviewSheet from './ReviewSheet.vue';

export function mountReviewSheet(queue: HTMLElement) {
    const host = document.createElement('div');
    queue.append(host);
    createApp(ReviewSheet, { queue }).mount(host);
}

<script setup lang="ts">
import {
    DialogClose, DialogContent, DialogDescription, DialogOverlay, DialogPortal, DialogRoot, DialogTitle,
} from 'reka-ui';
import { onMounted, onUnmounted, ref, shallowRef, watchPostEffect } from 'vue';

const { queue } = defineProps<{ queue: HTMLElement }>();
const active = shallowRef<HTMLTemplateElement>();
const body = ref<HTMLElement>();
const open = ref(false);
let opener: HTMLAnchorElement | undefined;

function openSheet(event: MouseEvent) {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if (!(event.target instanceof Element)) return;
    const link = event.target.closest<HTMLAnchorElement>('a[data-review-link]');
    const template = link?.nextElementSibling;
    if (!(template instanceof HTMLTemplateElement) || !link) return;

    event.preventDefault();
    opener = link;
    active.value = template;
    open.value = true;
}

watchPostEffect(() => {
    if (body.value && active.value) {
        body.value.replaceChildren(active.value.content.cloneNode(true));
    }
});

onMounted(() => {
    for (const link of queue.querySelectorAll('[data-review-link]')) link.setAttribute('aria-haspopup', 'dialog');
    queue.addEventListener('click', openSheet);
    queue.dataset.reviewReady = '';
});
onUnmounted(() => queue.removeEventListener('click', openSheet));

function restoreFocus(event: Event) {
    if (!opener?.isConnected) return;
    event.preventDefault();
    opener.focus({ preventScroll: true });
}
</script>

<template>
    <DialogRoot v-model:open="open">
        <DialogPortal>
            <DialogOverlay class="review-overlay" />
            <DialogContent class="review-sheet" @close-auto-focus="restoreFocus">
                <header class="review-sheet-heading">
                    <div>
                        <DialogTitle class="review-sheet-title">{{ active?.dataset.title }}</DialogTitle>
                        <DialogDescription class="review-sheet-context">{{ active?.dataset.context }}</DialogDescription>
                    </div>
                    <DialogClose class="review-sheet-close" aria-label="Tutup pemeriksaan">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" d="M5 5l14 14M19 5L5 19" />
                        </svg>
                    </DialogClose>
                </header>
                <div ref="body" class="review-sheet-body"></div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>

<template>
    <div aria-hidden="true" data-skeleton>
        <div
            v-for="index in 5"
            :key="index"
            class="pub-lane flex items-center gap-3 py-3"
        >
            <span
                class="pub-skeleton"
                style="width: 2.75em; height: 2.75em"
            ></span>
            <span class="flex flex-1 flex-col gap-2">
                <span
                    class="pub-skeleton"
                    style="width: 60%; height: 1.125em"
                ></span>
                <span
                    class="pub-skeleton"
                    style="width: 85%; height: 0.875em"
                ></span>
            </span>
            <span
                class="pub-skeleton"
                style="width: 3.5em; height: 1.75em"
            ></span>
        </div>
    </div>
</template>

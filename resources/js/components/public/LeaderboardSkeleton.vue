<template>
    <div class="pub-body" aria-hidden="true" data-skeleton>
        <div v-for="index in 5" :key="index" class="pub-lane pub-skeleton-row">
            <span class="pub-skeleton pub-skeleton-plate"></span>
            <span class="pub-skeleton-body">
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
                style="width: 3.5em; height: 1.5em"
            ></span>
        </div>
    </div>
</template>

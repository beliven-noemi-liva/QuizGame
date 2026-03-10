<template>
    <div class="bg-gray-800 rounded p-6 border border-sky-200 mb-4">
        <h2 class="text-xl font-bold text-sky-200 mb-4 flex items-center">
            Leaderboard
        </h2>
        
        <div class="space-y-3">
            <div class="grid grid-cols-3 text-xs font-semibold text-gray-500 uppercase tracking-wider pb-2 border-b border-gray-700">
                <span>Player</span>
                <span class="text-center">Status</span>
                <span class="text-right">Points</span>
            </div>

            <div 
                v-for="player in props.players" 
                :key="player.id"
                class="grid grid-cols-3 items-center py-2 border-b border-gray-700/50 last:border-0"
                :class="{'opacity-50': player.eliminated}"
            >
                <span class="font-medium text-gray-200">
                    {{ player.name }}
                    <span v-if="player.id === currentUserId" class="text-[10px] bg-sky-900 text-sky-200 px-1 rounded ml-1">YOU</span>
                </span>

                <span class="text-center text-sm">
                    <span v-if="player.eliminated" class="text-red-400">Eliminated</span>
                    <span v-else class="text-sky-400">Active</span>
                </span>

                <div class="text-right">
                    <span class="text-lg font-mono font-bold text-sky-100">{{ player.points }}</span>
                    <span class="text-gray-500 text-sm">/5</span>
                </div>
            </div>

            <div v-if="players.length === 0" class="text-gray-500 text-center py-4 text-sm italic">
                No players joined yet.
            </div>
        </div>
    </div>
</template>

<script setup>

const props = defineProps({
    players: {
        type: Array,
        required: true
    },
    currentUserId: {
        type: Number,
        default: null
    }
});

</script>
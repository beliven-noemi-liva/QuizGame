<template>
    <div v-if="show" class="fixed inset-0 bg-black  flex items-center justify-center p-4 z-2">
        <div class="rounded-lg p-8 shadow-xl text-center max-w-sm w-full border border-sky-200">
            <h2 v-if="isWinner" class="text-3xl font-bold text-white mb-4">
                CONGRATULATIONS
            </h2>
            <h2 v-else class="text-3xl font-bold text-white mb-4">
                GAME OVER!
            </h2>
            <p v-if="isWinner" class="text-xl text-sky-200 mb-6 font-semibold">
                You won the game!
            </p>
            <p v-else class="text-xl text-sky-200 mb-6">
                The winner is <span class="font-bold">"{{ winnerName }}"</span>
            </p>

            <div v-if="isAdmin" class="mt-8">
                <PrimaryButton @click="restartGame" class="w-full">
                    Restart Game
                </PrimaryButton>
            </div>
            <p v-else class="text-gray-400 text-sm mt-6">
                Waiting for admin to restart the game...
            </p>
        </div>
    </div>
</template>

<script setup>
    import { defineProps, defineEmits, computed } from 'vue';
    import axios from 'axios'; 
    import PrimaryButton from '@/Components/PrimaryButton.vue';

    // Define the properties that this component expects from its parent
    const props = defineProps({
        show: Boolean, 
        winnerName: String, 
        winnerId: Number, 
        currentUserId: Number, 
        isAdmin: Boolean, 
    });

    const emit = defineEmits(['gameRestarted']); 

    // to show different layout for the winner
    const isWinner = computed(() => {
    return props.currentUserId && props.winnerId === props.currentUserId;
    });

    // only admin can restart
    const restartGame = async () => {

    try {
        const response = await axios.post(route('admin.game-restart'));
        emit('gameRestarted');
    } catch (error) {
        console.error('Error restarting game:', error);
        // Provide user feedback in case of an error
        alert('Failed to restart game. Please check console for more details.');
    } 
    };
</script>

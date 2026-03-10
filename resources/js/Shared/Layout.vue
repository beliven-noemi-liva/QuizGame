<template>
    <div class="bg-black text-white min-h-screen pb-10">
        <div class="px-10 ">
            <div class="flex justify-between items-center py-4 border-b border-white/10 z-20">
                <div></div>

                <div class="space-x-6 font-bold ">
                <Link href="/">QuizGame</Link>
                </div>

                <div class="space-x-6 font-bold">
                    <form>
                        <button
                            v-if="page.props.user"
                            @click="logout"
                            class="text-sky-200 hover:text-sky-400 px-4 py-2 cursor-pointer"
                        >
                            Logout
                        </button>
                    </form>
                </div>
            </div>

            <main class="mt-10 max-w-[986px] mx-auto">
                <div v-if="!page.props.user">
                    <slot />
                </div>

                <div v-else class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <div class="lg:col-span-2">
                        <slot />
                    </div>

                    <div class="lg:col-span-1">
                        <div class="sticky top-10">
                            <Leaderboard 
                                :players="localPlayers" 
                                :current-user-id="page.props.user.id"
                            />
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
</template>

<script setup>

    import { Link, router, usePage } from '@inertiajs/vue3'
    import { ref, onMounted, onUnmounted, watch } from 'vue'
    import axios from 'axios'
    import Leaderboard from '@/Components/Leaderboard.vue'

    const page = usePage()
    const localPlayers = ref(page.props.leaderboard || [])

    //let leaderboardInterval = null

    function logout() {
        router.delete('/logout', {
            onFinish: () => {
            router.get('/')
            },
        })
    }

    // Function to refresh leaderboard data
    async function refreshLeaderboard() {
        try {
            const response = await axios.get(route('api.leaderboard'));
            localPlayers.value = response.data.players;

        } catch (error) {
            console.error("Leaderboard refresh failed", error);
        }
    }

    onMounted(() => {
        if (page.props.user) {
           // leaderboardInterval = setInterval(refreshLeaderboard, 5000);
           refreshLeaderboard();

            // listen for the channel "quiz-game"
            if (typeof window !== 'undefined' && window.Echo) {
                window.Echo.private('quiz-game')
                    .listen('.game.updated', (event) => {
                        refreshLeaderboard();
                    });
            } else {
                //
            }
        }
    })

    onUnmounted(() => {
        //if (leaderboardInterval) clearInterval(leaderboardInterval);
        if (typeof window !== 'undefined' && window.Echo) {
                window.Echo.leaveChannel('quiz-game');
            }
        })

    // Update local state if Inertia reloads the props
    watch(() => page.props.leaderboard, (newData) => {
        localPlayers.value = newData;
    });
</script>
<template>
    <div class="mb-4 border rounded p-5 flex flex-col sm:flex-row justify-between items-start sm:items-center" :class="question.winner_name === user.name ? 'border-sky-500' : 'border-sky-200'">
        <div class="flex-grow mb-4 sm:mb-0">
            <p v-if="question.text" class="block text-sky-200 text-lg sm:text-xl font-semibold mb-2">
                {{ question.text }}
            </p>

            <!-- Status -->
            <div class="text-sm">
                <span class="font-bold">Status: </span>
                <span>
                    {{ question.status.toUpperCase() }}
                </span>
            </div>

            <!-- Winner -->
            <p v-if="question.status === 'finished' && question.winner_name" class="text-sm mt-1 text-sky-300">
                Winner: <span class="font-bold ">{{ question.winner_name }}</span>
            </p>

            <!-- Player actions -->
            <div v-if="user && user.role === 'player'" class="mt-2">
                <div v-if="question.status === 'active' && !question.claimed_by">
                    <PrimaryButton @click="claimQuestion" :disabled="isClaiming || user.eliminated">
                        {{ user.eliminated ? 'Eliminated' : (isClaiming ? 'Claiming...' : 'Claim Question') }}
                    </PrimaryButton>
                    <p v-if="user.eliminated" class="text-sky-500 text-sm mt-1">You are eliminated and cannot claim.</p>                  
                </div>
                <div v-else-if="question.status === 'claimed'">
                    <!-- If the current player claimed it -->
                    <div v-if="user.id === question.claimed_by.id">
                        <p class="text-sky-300 text-sm mb-2">You claimed this question! Submit your answer:</p>
                        <TextInput
                            id="player-answer"
                            label="Your Answer"
                            v-model="playerAnswer"
                            required
                            class="mb-2 w-full"
                        />
                        <PrimaryButton @click="submitAnswer" :disabled="!playerAnswer.trim() || isSubmittingAnswer">
                            {{ isSubmittingAnswer ? 'Submitting...' : 'Submit Answer' }}
                        </PrimaryButton>
                    </div>
                    <!-- If another player claimed it -->
                    <div v-else>
                        <p class="text-sky-300 text-sm mt-1">
                            Claimed by: <span class="font-bold">{{ question.claimed_by_name || 'Unknown' }}.</span>
                            Waiting for their answer.
                        </p>
                    </div>
                </div>

                <div v-else-if="question.status === 'finished' || question.answer ">
                    <p :class="{'text-sky-100': question.verified, 'text-sky-500': question.verified === false}" class="text-sm mt-1">
                        Answer: {{ question.answer }} || <span>{{ question.verified ? 'Correct' : 'Incorrect' }}</span>.
                    </p>
                </div>
            </div>

            <!-- Admin actions -->
            <div v-if="user && user.role === 'admin'" class="mt-2 flex flex-wrap gap-2">
                <div v-if="question.status === 'waiting'">
                    <PrimaryButton @click="activateQuestion">
                        Activate
                    </PrimaryButton>
                </div>
                <div v-else-if="question.status === 'claimed'">
                    <p class="text-sky-300 text-sm mb-2">Claimed by: <span class="font-bold">{{ question.claimed_by_name || 'Unknown' }}</span>.<br/> Waiting for player to submit their answer.</p>
                    <PrimaryButton @click="concludeQuestion">
                        Conclude (player didn't answer)
                    </PrimaryButton>
                </div>
                <div v-else-if="question.status === 'answered'">
                    <p class="text-sky-300 text-sm mb-2">Claimed by: <span class="font-bold">{{ question.claimed_by_name || 'Unknown' }}</span></p>
                    <p class="text-sky-100 text-sm mb-2">Player's Answer: <span class="font-bold italic">"{{ question.answer }}"</span></p>
                    <div class="flex flex-wrap gap-2">
                        <PrimaryButton @click="verifyAnswer(true)" class="bg-green-500 hover:bg-green-700 px-4 py-2 text-sm">
                            Mark Correct
                        </PrimaryButton>
                        <PrimaryButton @click="verifyAnswer(false)" class="bg-red-500 hover:bg-red-700 px-4 py-2 text-sm">
                            Mark Incorrect
                        </PrimaryButton>
                    </div>
                </div>
                <div v-else-if="question.status === 'finished'">
                     <p :class="{'text-sky-100': question.verified, 'text-sky-500': question.verified === false}" class="text-sm mt-1">
                        Answer: <span class="font-bold">{{ question.verified ? 'Correct' : 'Incorrect' }}</span>.
                    </p>
                </div>
            </div>
        </div>

        <!-- Timer display for active questions -->
        <div v-if="question.status === 'active' && question.started_at"
             class="block text-sm text-sky-200 font-bold ml-0 sm:ml-4 flex-shrink-0">
            <span v-if="remainingSeconds > 0">
               <span class="text-xl">{{ remainingSeconds }}s</span>
            </span>
            <span v-else>
                Time over!
            </span>
        </div>
        <div v-else-if="question.status === 'claimed' && user && user.role === 'admin'">
            <span class="text-gray-400">Admin: Player needs to submit answer.</span>
        </div>
        <div v-else-if="question.status === 'answered' && user && user.role === 'admin'">
            <span class="text-gray-400">Admin: Verify submitted answer.</span>
        </div>
        <div v-else class="block text-gray-400 text-sm font-bold ml-0 sm:ml-4 flex-shrink-0">
            <span v-if="['claimed', 'answered', 'finished'].includes(question.status) && user && user.role === 'admin'">
                Status: {{ question.status }}
            </span>
        </div>
    </div>
</template>

<script setup>
    import { ref, onMounted, onBeforeUnmount, watch } from 'vue';
    import { router } from '@inertiajs/vue3';
    import axios from 'axios'
    import PrimaryButton from '@/Components/PrimaryButton.vue';
    import TextInput from '@/Components/TextInput.vue';
    const props = defineProps({
        question: {
            type: Object,
            required: true,
        },
        user: { 
            type: Object,
            required: true,
        },
        // Callback function to trigger a parent-level question fetch (polling)
        triggerPoll: {
            type: Function,
            required: true,
        }
    });

    const remainingSeconds = ref(0);
    const playerAnswer = ref(''); 

    let intervalId = null;

    const isSubmittingAnswer = ref(false); // Loading state for player 'Anser' button
    const isClaiming = ref(false); // Loading state for player 'Claim' button

    //Computes the remaining time for the question timer.
    function computeRemainingSeconds() {
        // Timer only runs if the question is 'active'
        if (props.question.status !== 'active' || !props.question.started_at) {
            remainingSeconds.value = 0;
            return;
        }

        const timerDuration = props.question.timer ?? 30; 
        const startedAt = new Date(props.question.started_at);
        const endTime = new Date(startedAt.getTime() + timerDuration * 1000);
        const now = new Date();

        const diffMs = endTime.getTime() - now.getTime();
        const diffSec = Math.ceil(diffMs / 1000);

        remainingSeconds.value = diffSec > 0 ? diffSec : 0;
    }


    // Starts the countdown 
    function startCountdown() {
        // Clear any existing interval to prevent multiple timers for the same question
        if (intervalId) {
            clearInterval(intervalId);
        }

        // Initial computation immediately  
        computeRemainingSeconds(); 

        // Only start interval if question is active and timer has time left
        if (props.question.status === 'active' && remainingSeconds.value > 0) {
            intervalId = setInterval(() => {
                computeRemainingSeconds();
                if (remainingSeconds.value <= 0) {
                    clearInterval(intervalId);
                    intervalId = null;
                    // When timer runs out,tell parent to poll
                    props.triggerPoll();
                }
            }, 1000);
        }
        if(props.question.status === 'active' && remainingSeconds.value == 0){
            axios.post(route('admin.questions.conclude', props.question.id));
            props.triggerPoll();
        }
    }

    onMounted(() => {
        startCountdown();
    });

    onBeforeUnmount(() => {
        if (intervalId) {
            clearInterval(intervalId);
        }
    });

    // Watch for changes in question status, timer, or claimed_by to restart countdown or reset answer input
    watch(
        () => [props.question.status, props.question.started_at, props.question.timer, props.question.claimed_by],
        () => {
            // Restart countdown if relevant properties change
            startCountdown();
        },
        { deep: true } // Use deep watch to detect changes within question object properties
    );

    // ADMIN ACTION
    const activateQuestion = () => {
        router.post(route('admin.questions.activate', props.question.id), {}, {
            preserveScroll: true,
            onFinish: () => {
                // Inform parent to refresh all questions
                props.triggerPoll(); 
            },
            onError: (errors) => {
                console.error('Activation error:', errors);
                alert('Error activating question. Check console for details.');
            },
        });
    };

    const verifyAnswer = (isCorrect) => {
        router.post(route('admin.questions.verify', props.question.id), { is_correct: isCorrect }, {
            preserveScroll: true,
            onFinish: () => {
                // Inform parent to refresh all questions
                props.triggerPoll(); 
            },
            onError: (errors) => {
                console.error('Verification error:', errors);
                alert('Error verifying answer. Check console for details.');
            },
        });
    };

    // TODO: capire se serve questa che per ora è solo nel caso in cui un utente prenoti ma non risponda 
    const concludeQuestion = () => {
        router.post(route('admin.questions.conclude', props.question.id), {}, {
            preserveScroll: true,
            onFinish: () => {
                props.triggerPoll(); 
            },
            onError: (errors) => {
                console.error('Conclude error:', errors);
                alert('Error concluding question. Check console for details.');
            },
        });
    };

    // PLAYER ACTION
    const claimQuestion = () => {
        isClaiming.value = true;
        router.post(route('player.questions.claim', props.question.id), {}, {
            preserveScroll: true,
            onFinish: () => {
                isClaiming.value = false;
                props.triggerPoll(); 
            },
            onError: (errors) => {
                console.error('Claim error:', errors);
                alert('Error claiming question. Check console for details.');
            },
        });
    };

    const submitAnswer = () => {
        if (!playerAnswer.value.trim()) { 
            alert('Please enter an answer before submitting.');
            return;
        }

        isSubmittingAnswer.value = true; 
        router.post(route('player.questions.submit-answer', props.question.id), {
            answer_text: playerAnswer.value, 
        }, {
            preserveScroll: true,
            onFinish: () => {
                isSubmittingAnswer.value = false; 
                // Refresh questions after submission
                props.triggerPoll(); 
            },
            onError: (errors) => {
                console.error('Submit answer error:', errors);
                alert('Error submitting answer. Check console for details.');
                isSubmittingAnswer.value = false; 
            },
        });
    };
</script>
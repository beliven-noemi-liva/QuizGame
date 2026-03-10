<template>
    <Head title="Quiz Home"/>
    <div class="p-6">
        <div class="max-w-4xl mx-auto">

            <!-- Admin Panel -->
            <div v-if="user && user.role === 'admin'">
                <Heading>Admin Panel - {{ user.name }}</Heading>
                <form @submit.prevent="submit" class="p-6 rounded-lg mb-8">
                    <TextInput
                        id="text"
                        label="Write the next question"
                        v-model="form.text"
                        required
                        class="mb-4"
                    />
                    <PrimaryButton type="submit">
                        Submit
                    </PrimaryButton>
                    <div v-if="form.errors.text" class="text-sky-500 text-sm mt-1">{{ form.errors.text }}</div>
                </form>

                <div class="mt-8">
                    <h2 class="font-bold text-center text-2xl mb-6 text-sky-100">All Questions</h2>
                    <div v-if="questionsList.length === 0" class="text-center text-gray-400">
                        No questions yet.
                    </div>
                    <QuestionCard
                        v-for="question in sortedAdminQuestions"
                        :key="question.id"
                        :question="question"
                        :user="user"
                        :triggerPoll="fetchQuestions"
                        class="bg-gray-800"
                    />
                </div>
            </div>

            <!-- Player Panel -->
            <div v-else-if="user && user.role === 'player'">
                <Heading>Player - {{ user.name }} </Heading>
                <h2 class="font-bold text-center text-sm mb-6 text-sky-100 underline underline-offset-4">Points: {{ points }} / Eliminated: {{ eliminated ? 'Yes' : 'No' }}</h2>
                <div class="mt-8">
                     <h2 class="font-bold text-center text-xl mb-4 text-sky-200">Current Question</h2>
                     <!-- Only the active question -->
                     <div v-if="activeOrClaimedQuestion && !eliminated">
                        <QuestionCard
                            :key="activeOrClaimedQuestion.id"
                            :question="activeOrClaimedQuestion"
                            :user="user"
                            :triggerPoll="fetchQuestions"
                        />
                     </div>
                     <div v-else-if="eliminated" class="text-center text-sky-500 mb-6">
                        Game over, you are eliminated :(
                    </div>                     
                     <div v-else class="text-center text-gray-400 mb-6">
                        No active questions. Waiting for admin to activate one.
                    </div>

                    <h3 class="font-bold text-center text-xl mt-8 mb-4 text-sky-200">Past Questions</h3>
                    <!-- All the question history but not the waiting one -->
                    <div v-if="pastQuestions.length > 0">
                        <QuestionCard
                            v-for="question in pastQuestions"
                            :key="question.id"
                            :question="question"
                            :user="user"
                            :triggerPoll="fetchQuestions"
                            class="bg-gray-800"
                        />
                    </div>
                    <div v-else class="text-center text-gray-400">
                        No past questions.
                    </div>
                </div>
            </div>
            
            <div v-else class="text-center text-gray-400">
                Please log in or register to play/administer the quiz.
            </div>
        </div>
    </div>
        <!-- Game Over Modal -->
    <GameOverModal
      :show="isGameover"
      :winner-name="gameWinnerName"
      :winner-id="gameWinnerId"
      :current-user-id="user ? user.id : null"
      :is-admin="user && user.role === 'admin'"
      @gameRestarted="handleGameRestarted"
    />
</template>

<script setup>
  import { router, useForm, Head } from '@inertiajs/vue3';
  import { ref, onMounted, onUnmounted, computed, watch} from 'vue';
  import axios from 'axios'; 
  import TextInput from '@/Components/TextInput.vue';
  import PrimaryButton from '@/Components/PrimaryButton.vue';
  import QuestionCard from '@/Components/QuestionCard.vue';
  import GameOverModal from '../Components/GameOverModal.vue';
  import Heading from '@/Components/Heading.vue';
  import { useSortedQuestions } from '@/Composables/useSortedQuestions';


  const props = defineProps({
    user: {
      type: Object,
      required: false,
      default: null,
    },
    questions: {
      type: Array,
      required: true,
    },
  });

  const questionsList = ref(props.questions || []); 
  const sortedAdminQuestions = useSortedQuestions(questionsList);
  const dataUser=ref(props.user || []);
  let pollingInterval = null; 

  const isGameover = ref(false);
  const gameWinnerId = ref(null);
  const gameWinnerName = ref(null);

  //update point and eliminated
  const points = computed(() => {
    return dataUser.value ? dataUser.value.points : 0;
  });
  const eliminated  = computed(() => {
    return dataUser.value ? dataUser.value.eliminated : false;
  });

  // LIST OF QUESTION
  const activeOrClaimedQuestion = computed(() => {
    return questionsList.value && questionsList.value.find(q => ['active', 'claimed'].includes(q.status));
  });
  const pastQuestions = computed(() => {
    return questionsList.value ? questionsList.value.filter(q => !['active', 'claimed','waiting'].includes(q.status)) : [];
  });

  // form to create a new question
  const form = useForm({
    text: '', 
  });

  // Calling periodically by polling to fetch question
  async function fetchQuestions() {
    try {
      const response = await axios.get(route('api.questions')); 
      questionsList.value = response.data.questions; 
    } catch (error) {
      console.error('Error fetching questions:', error);
    }
  }
  // Calling periodically by polling to fetch user's status
  async function fetchStatus(){
    try{
      //user status
      if(props.user){
        const userStatusResponse = await axios.get(route('api.user-status'));
        dataUser.value = { ...dataUser.value, ...userStatusResponse.data };
      }
      //game status
      const gameStateResponse = await axios.get(route('api.game-state'));
      isGameover.value = gameStateResponse.data.is_game_over;
      gameWinnerId.value = gameStateResponse.data.winner_id;
      gameWinnerName.value = gameStateResponse.data.winner_name;
    }catch (error) {
    }
  }
  // Handle game restart from modal
  const handleGameRestarted = () => {
    fetchQuestions(); 
    fetchStatus(); 
    isGameover.value = false; // Close modal immediately
    gameWinnerId.value = null;
    gameWinnerName.value = null;
  };

  // ADMIN: create a new question 
  function submit() {
    form.post(route('admin.questions.store'), { 
      onSuccess: () => {
        form.reset('text'); 
        // Immediately fetch questions to update admin's view
        fetchQuestions(); 
      },
      onError: (errors) => {
        console.error('Question submission error:', errors);
      }
    });
  }

  onMounted(() => {
    // Start polling for questions every 3 seconds 
    /*pollingInterval = setInterval(() => {
      fetchQuestions();
      fetchStatus();
    }, 3000);*/
    // initial fetch
    fetchQuestions();
    fetchStatus();

    // listen for "quiz-game"
    if (window.Echo) {
        window.Echo.private('quiz-game') 
            .listen('.game.updated', (e) => {
                fetchQuestions();
                fetchStatus();
            })
            .error((err) => {
                console.error("Errore Echo Home:", err);
            });
    }
  });
  onUnmounted(() => {
      /*if (pollingInterval) {
          clearInterval(pollingInterval);
          pollingInterval = null;
      }*/
    if (typeof window !== 'undefined' && window.Echo !== undefined) {
        window.Echo.leaveChannel('quiz-game');
    } 
  });
</script>
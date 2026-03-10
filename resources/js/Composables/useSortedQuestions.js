import { computed } from 'vue';

/**
 * A composable function to sort a list of quiz questions
 * specifically for the admin panel's display requirements.
 *
 * @param {Ref<Array>} questionsList - A Vue ref containing the array of question objects.
 * @returns {ComputedRef<Array>} A computed property that returns the sorted list of questions.
 */
export function useSortedQuestions(questionsList) {
    const sortedAdminQuestions = computed(() => {
        if (!questionsList.value) return [];

        // Create a shallow copy to avoid mutating the original array passed as prop
        const questions = [...questionsList.value];

        // Define priority for sorting: answered first, then waiting, then others
        const getStatusPriority = (status) => {
            if (status === 'claimed') return 1;
            if (status === 'waiting') return 2;
            return 3; // All other statuses
        };

        return questions.sort((a, b) => {
            const priorityA = getStatusPriority(a.status);
            const priorityB = getStatusPriority(b.status);

            // Primary sort by status priority
            if (priorityA !== priorityB) {
                return priorityA - priorityB;
            }

            // Secondary sort: if priorities are the same, sort by created_at in descending order
            // (newer questions first within the same status group)
            // Assuming 'created_at' is a string that can be parsed by Date
            const dateA = a.created_at ? new Date(a.created_at) : 0;
            const dateB = b.created_at ? new Date(b.created_at) : 0;
            return dateB.getTime() - dateA.getTime();
        });
    });

    return sortedAdminQuestions;
}
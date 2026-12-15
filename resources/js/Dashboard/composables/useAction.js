import { reactive } from 'vue';
import { errorMessage, hintMessage } from '../utils/errorMessages.js';

/**
 * Runs something that can fail and keeps track of it: `isBusy` while it runs, `error` with the
 * text to show. Texts live in utils/errorMessages.js. Use one per place where an error is shown:
 *
 *     const saving = useAction('customer.save');
 *     const save = () => saving.run(async () => emit('saved', await updateCustomer(id, form.value)));
 *
 * @param {string} defaultAction What is being done, a key of ACTIONS.
 */
export function useAction(defaultAction) {
    const state = reactive({
        isBusy: false,
        error: '',

        /** Returns whether it worked. Pass `action` when this run does something else than the default. */
        async run(callback, action = defaultAction) {
            state.isBusy = true;
            state.error = '';
            try {
                await callback();

                return true;
            } catch (error) {
                state.showError(error, action);

                return false;
            } finally {
                state.isBusy = false;
            }
        },

        showError(error, action = defaultAction) {
            state.error = errorMessage(error, action);
        },

        /** For input that is wrong before anything is sent; a key of HINTS. */
        showHint(hint) {
            state.error = hintMessage(hint);
        },

        clear() {
            state.error = '';
        },
    });

    return state;
}

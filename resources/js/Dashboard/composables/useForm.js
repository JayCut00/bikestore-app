import { computed, ref } from 'vue';

/**
 * A form that starts empty or with the values of an existing record.
 *
 * @param {() => object} createEmpty One of the empty forms in utils/forms.js; its keys are the form's fields.
 * @param {?object} values Other keys are ignored; missing and null values stay empty.
 */
export function useForm(createEmpty, values = null) {
    const filledWith = (source) =>
        Object.fromEntries(Object.entries(createEmpty()).map(([field, emptyValue]) => [field, source?.[field] ?? emptyValue]));

    const form = ref(filledWith(values));
    const filled = ref(JSON.stringify(form.value));

    /** Has input that was not there when the form was last filled. */
    const isDirty = computed(() => JSON.stringify(form.value) !== filled.value);

    /** Without values the form becomes empty. */
    function fill(newValues = null) {
        form.value = filledWith(newValues);
        filled.value = JSON.stringify(form.value);
    }

    return { form, isDirty, fill };
}

<script setup>
import { computed } from 'vue';

/**
 * Bike form fields. By default only the basics (brand, model, type, colour);
 * with `complete` also the details staff fill in at drop-off.
 */
const bike = defineModel({ type: Object, required: true });

const props = defineProps({
    // From GET /bike-options: { types, colors, wheel_sizes, motor_systems }
    options: { type: Object, required: true },
    complete: { type: Boolean, default: false },
    // Prefix for element ids, so two forms on one page don't clash.
    idPrefix: { type: String, default: 'bike' },
});

const selectedColorHex = computed(() => props.options.colors.find((color) => color.value === bike.value.color)?.hex);
const hasMotor = computed(() => ['e-bike', 'cargo'].includes(bike.value.type) || Boolean(bike.value.motor_system));
</script>

<template>
    <div class="field-row">
        <div class="form-group">
            <label :for="`${idPrefix}-brand`">Marke</label>
            <input :id="`${idPrefix}-brand`" v-model="bike.brand" type="text" placeholder="z. B. Cube" autocomplete="off" />
        </div>
        <div class="form-group">
            <label :for="`${idPrefix}-model`">Modell <span class="optional">(optional)</span></label>
            <input :id="`${idPrefix}-model`" v-model="bike.model" type="text" autocomplete="off" />
        </div>
    </div>
    <div class="field-row">
        <div class="form-group">
            <label :for="`${idPrefix}-type`">Typ</label>
            <select :id="`${idPrefix}-type`" v-model="bike.type">
                <option :value="null" disabled>Typ wählen…</option>
                <option v-for="type in options.types" :key="type.value" :value="type.value">{{ type.label }}</option>
            </select>
        </div>
        <div class="form-group">
            <label :for="`${idPrefix}-color`">
                Farbe
                <span v-if="selectedColorHex" class="color-dot" :style="{ background: selectedColorHex }"></span>
            </label>
            <select :id="`${idPrefix}-color`" v-model="bike.color">
                <option :value="null" disabled>Farbe wählen…</option>
                <option v-for="color in options.colors" :key="color.value" :value="color.value">{{ color.value }}</option>
            </select>
        </div>
    </div>

    <template v-if="complete">
        <div class="field-row">
            <div class="form-group">
                <label :for="`${idPrefix}-wheel`">Laufradgröße</label>
                <select :id="`${idPrefix}-wheel`" v-model="bike.wheel_size">
                    <option :value="null">–</option>
                    <option v-for="size in options.wheel_sizes" :key="size" :value="size">{{ size }}</option>
                </select>
            </div>
            <div class="form-group">
                <label :for="`${idPrefix}-frame-size`">Rahmengröße (cm)</label>
                <input :id="`${idPrefix}-frame-size`" v-model.number="bike.frame_size" type="number" min="30" max="70" inputmode="numeric" />
            </div>
        </div>
        <div class="form-group">
            <label :for="`${idPrefix}-frame-number`">Rahmennummer <span class="optional">(optional)</span></label>
            <input :id="`${idPrefix}-frame-number`" v-model="bike.frame_number" type="text" autocomplete="off" />
        </div>
        <div v-if="hasMotor" class="field-row">
            <div class="form-group">
                <label :for="`${idPrefix}-motor`">Motorsystem</label>
                <input :id="`${idPrefix}-motor`" v-model="bike.motor_system" type="text" :list="`${idPrefix}-motor-list`" autocomplete="off" />
                <datalist :id="`${idPrefix}-motor-list`">
                    <option v-for="motor in options.motor_systems" :key="motor" :value="motor"></option>
                </datalist>
            </div>
            <div class="form-group">
                <label :for="`${idPrefix}-battery`">Akku</label>
                <input :id="`${idPrefix}-battery`" v-model="bike.battery_type" type="text" placeholder="z. B. Bosch PowerTube 625" autocomplete="off" />
            </div>
        </div>
        <div class="form-group">
            <label :for="`${idPrefix}-notes`">Werkstattnotizen</label>
            <textarea :id="`${idPrefix}-notes`" v-model="bike.notes" rows="3"></textarea>
        </div>
    </template>
</template>

<style scoped>
.field-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.field-row .form-group {
    min-width: 0;
}

.field-row input,
.field-row select {
    width: 100%;
}

.optional {
    font-size: 16px;
    font-weight: 600;
    color: var(--muted);
}

.color-dot {
    display: inline-block;
    width: 18px;
    height: 18px;
    margin-left: 6px;
    vertical-align: middle;
    border-radius: 50%;
    border: 2px solid var(--dark);
}
</style>

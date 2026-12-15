<script setup>
import { computed, ref } from 'vue';
import ExtraWorkModal from '../modals/ExtraWorkModal.vue';
import { reviewProposal, withdrawProposal } from '../../api/approvalApi.js';
import { formatCents } from '../../utils/priceUtils.js';
import { formatTimestamp } from '../../utils/ticketUtils.js';

/** Extra work on the ticket page: proposals with their state, and the owner's check. */
const props = defineProps({
    // Ticket page data, with approval_requests (newest first) and customer_url.
    ticket: { type: Object, required: true },
    user: { type: Object, required: true },
    mechanics: { type: Array, required: true },
    isOnline: { type: Boolean, required: true },
});

const emit = defineEmits(['updated']);

const isModalOpen = ref(false);
const isBusy = ref(false);
const errorMessage = ref('');
const rejectNote = ref('');
const isRejecting = ref(false);
const isCopied = ref(false);

/** How the customer is told automatically; empty when staff has to do it. */
const linkChannels = computed(() => [props.ticket.customer.sms_opt_in && 'SMS', props.ticket.customer.email && 'E-Mail'].filter(Boolean).join(' und '));

const hasOpenProposal = () => props.ticket.approval_requests.some((proposal) => ['in_review', 'sent'].includes(proposal.status));

async function run(action) {
    isBusy.value = true;
    errorMessage.value = '';
    try {
        emit('updated', await action());
        isRejecting.value = false;
        rejectNote.value = '';
    } catch (error) {
        errorMessage.value = error.message;
    } finally {
        isBusy.value = false;
    }
}

const approve = (proposal) => run(() => reviewProposal(proposal.id, true));
const reject = (proposal) => run(() => reviewProposal(proposal.id, false, rejectNote.value.trim() || null));

function withdraw(proposal) {
    if (window.confirm('Vorschlag zurückziehen? Der Kunde kann dann nicht mehr antworten.')) {
        run(() => withdrawProposal(proposal.id));
    }
}

function onProposed(ticket) {
    isModalOpen.value = false;
    emit('updated', ticket);
}

async function copyLink() {
    try {
        await navigator.clipboard.writeText(props.ticket.customer_url);
        isCopied.value = true;
        setTimeout(() => (isCopied.value = false), 3000);
    } catch {
        errorMessage.value = 'Kopieren nicht möglich. Bitte den Link markieren und kopieren.';
    }
}
</script>

<template>
    <section class="panel">
        <h2>Zusatzarbeiten</h2>

        <button
            v-if="user.can.propose_extra_work && ticket.status !== 'abgeholt' && !hasOpenProposal()"
            type="button"
            class="btn-save btn-propose"
            :disabled="!isOnline"
            @click="isModalOpen = true"
        >
            + Zusatzarbeit vorschlagen
        </button>
        <p v-if="!ticket.approval_requests.length" class="muted">Noch keine Zusatzarbeiten.</p>
        <p v-if="errorMessage" class="error" role="alert">{{ errorMessage }}</p>

        <article v-for="proposal in ticket.approval_requests" :key="proposal.id" class="proposal">
            <p class="state" :class="`state-${proposal.status}`">{{ proposal.status_label }}</p>
            <p class="muted">
                {{ proposal.proposed_by }} · {{ formatTimestamp(proposal.created_at) }}
                <template v-if="proposal.decided_at"> · Antwort {{ formatTimestamp(proposal.decided_at) }}</template>
            </p>
            <p>{{ proposal.reason }}</p>
            <ul>
                <li v-for="item in proposal.items" :key="item.id">
                    <span>
                        {{ item.name }}
                        <small>{{ item.detail }}<template v-if="item.safety_critical"> · Sicherheitsrelevant</template></small>
                    </span>
                    <span class="price">{{ formatCents(item.price_cents) }}</span>
                </li>
            </ul>
            <p class="total"><span>Summe</span><span>{{ formatCents(proposal.total_cents) }}</span></p>
            <p v-if="proposal.review_note" class="muted">Jonas: {{ proposal.review_note }}</p>

            <template v-if="proposal.status === 'in_review'">
                <p class="reasons">Prüfung nötig: {{ proposal.review_reasons.join(', ') }}</p>
                <div v-if="user.can.review_extra_work && !isRejecting" class="buttons">
                    <button type="button" class="btn-cancel" :disabled="isBusy || !isOnline" @click="isRejecting = true">Ablehnen</button>
                    <button type="button" class="btn-save" :disabled="isBusy || !isOnline" @click="approve(proposal)">Genehmigen und senden</button>
                </div>
                <div v-else-if="user.can.review_extra_work" class="form-group">
                    <label for="reject-note">Grund (optional)</label>
                    <input id="reject-note" v-model="rejectNote" maxlength="255" />
                    <div class="buttons">
                        <button type="button" class="btn-cancel" @click="isRejecting = false">Zurück</button>
                        <button type="button" class="btn-save" :disabled="isBusy || !isOnline" @click="reject(proposal)">Ja, ablehnen</button>
                    </div>
                </div>
            </template>

            <template v-if="proposal.status === 'sent'">
                <p v-if="linkChannels" class="muted">Der Kunde bekommt diesen Link per {{ linkChannels }}:</p>
                <p v-else class="reasons">Der Kunde hat keine E-Mail und möchte keine SMS. Bitte den Link selbst schicken:</p>
                <div class="link-row">
                    <input :value="ticket.customer_url" readonly aria-label="Link für den Kunden" @focus="$event.target.select()" />
                    <button type="button" class="btn-cancel" @click="copyLink">{{ isCopied ? 'Kopiert' : 'Kopieren' }}</button>
                </div>
            </template>

            <button
                v-if="user.can.propose_extra_work && ['in_review', 'sent'].includes(proposal.status)"
                type="button"
                class="btn-withdraw"
                :disabled="isBusy || !isOnline"
                @click="withdraw(proposal)"
            >
                Zurückziehen
            </button>
        </article>

        <ExtraWorkModal
            :open="isModalOpen"
            :ticket-id="ticket.id"
            :mechanics="mechanics"
            :needs-name="user.role === 'workshop'"
            :is-online="isOnline"
            @close="isModalOpen = false"
            @proposed="onProposed"
        />
    </section>
</template>

<style scoped>
.btn-propose {
    flex: none;
}

.proposal {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding-top: 14px;
    border-top: 2px solid var(--border);
    font-size: 20px;
}

.state {
    align-self: flex-start;
    padding: 4px 14px;
    border-radius: 999px;
    font-weight: 800;
    color: var(--white);
    background: var(--muted);
}

.state-in_review {
    background: var(--orange);
    color: var(--dark);
}

.state-sent {
    background: #6b5b95;
}

.state-approved {
    background: #2e7d5b;
}

li,
.total {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 6px 0;
}

li + li {
    border-top: 1px dashed var(--border);
}

small {
    display: block;
    font-size: 17px;
    color: var(--muted);
}

.price {
    white-space: nowrap;
    font-weight: 700;
}

.total {
    border-top: 3px solid var(--dark);
    font-size: 22px;
    font-weight: 800;
}

.muted {
    font-size: 18px;
    color: var(--muted);
}

.reasons {
    padding-left: 10px;
    border-left: 4px solid var(--orange);
    font-weight: 700;
}

.buttons,
.link-row {
    display: flex;
    gap: 10px;
}

.buttons button,
.link-row button {
    padding: 12px;
    font-size: 20px;
}

.link-row input {
    flex: 2;
    min-width: 0;
    padding: 8px 12px;
    font-size: 18px;
    background: var(--cream);
    border: 2px solid var(--border);
    border-radius: 10px;
}

.btn-withdraw {
    align-self: flex-start;
    min-height: 48px;
    font-weight: 700;
    text-decoration: underline;
    background: none;
    border: none;
    cursor: pointer;
}

.error {
    font-size: 20px;
    font-weight: 700;
    color: var(--danger);
}
</style>

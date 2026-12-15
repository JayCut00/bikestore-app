import { isoDue } from './ticketUtils.js';

/*
 * The empty version of every form, for useForm(). Field names match the API where possible.
 * Text starts as '', a choice that still has to be made as null.
 */

// "Angemeldet bleiben" is on by default: the workshop tablet should stay logged in.
export const emptyLogin = () => ({ email: '', password: '', remember: true });

export const emptyPasswordChange = () => ({ password: '', password_confirmation: '' });

export const emptyCustomer = () => ({ first_name: '', last_name: '', email: '', phone: '', sms_opt_in: false });

export const emptyBike = () => ({
    brand: '',
    model: '',
    type: null,
    color: null,
    frame_size: null,
    wheel_size: null,
    frame_number: '',
    motor_system: '',
    battery_type: '',
    notes: '',
});

export const emptyTicket = () => ({ subject: '', due_at: isoDue(1, '12:00'), mechanic_id: null, isBikeHere: true });

export const emptyTicketDetails = () => ({ subject: '', description: '', due_at: '', mechanic_id: null });

// Nobody is pre-selected: on the shared account, whoever changes the status must pick their own name.
export const emptyStatusChange = () => ({ status: null, custom_status_id: null, changed_by: null, due_at: '', parts_days: 3 });

/** What WorkItemPicker fills in: lines ready for the server. */
export const emptyWork = () => ({ items: [], isValid: false });

export const emptyProposal = () => ({ reason: '', proposed_by: null, work: emptyWork() });

export const emptyService = () => ({
    category: '',
    name: '',
    description: '',
    price: '',
    price_type: 'fixed',
    additionalPrice: '',
    hint_above_quantity: '',
    quantity_hint: '',
    parts_included: false,
    safety_relevance: null,
    credited_on_repair: false,
    concerns_motor_or_battery: false,
    remark: '',
});

export const emptyApprovalSettings = () => ({
    partLimit: '',
    totalLimit: '',
    review_apprentice: true,
    review_motor_or_battery: true,
    sms_parts_delay: true,
});

/** Name plus email or phone. */
export const isCustomerComplete = (customer) =>
    Boolean(customer.first_name.trim() && customer.last_name.trim() && (customer.email.trim() || customer.phone.trim()));

export const isBikeComplete = (bike) => Boolean(bike.brand.trim() && bike.type && bike.color);

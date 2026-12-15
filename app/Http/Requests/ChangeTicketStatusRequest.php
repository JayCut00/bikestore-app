<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use App\Role;
use App\TicketStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ChangeTicketStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('changeStatus', $this->ticket());
    }

    /**
     * Get the validation rules that apply to the request.
     * A sub-status must be active and belong to the chosen column.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(TicketStatus::class)->only([...TicketStatus::selectable(), $this->ticket()->status])],
            'custom_status_id' => [
                'nullable',
                'integer',
                Rule::exists('custom_statuses', 'id')->where('status', $this->input('status'))->where('active', true),
            ],
            // On the shared tablet people pick their name; with a personal login we know who it is.
            'changed_by' => [
                Rule::requiredIf($this->user()->role->isShared()),
                'nullable',
                'integer',
                Rule::exists('users', 'id')->whereIn('role', Role::assignable()),
            ],
            'parts_days' => [Rule::requiredIf($this->ordersParts()), 'nullable', 'integer', 'min:1', 'max:60'],
            'due_at' => [Rule::requiredIf($this->partsHaveArrived()), 'nullable', 'date'],
        ];
    }

    /**
     * Choosing exactly the current status and sub-status changes nothing.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $ticket = $this->ticket();
                $isSameStatus = $this->input('status') === $ticket->status->value;
                $isSameCustomStatus = (int) $this->input('custom_status_id') === (int) $ticket->custom_status_id;

                if ($isSameStatus && $isSameCustomStatus) {
                    $validator->errors()->add('status', 'Das Ticket hat diesen Status bereits.');
                }
                // Without agreed work the mechanic does not know what to do. Closing a ticket stays possible.
                if ($ticket->status === TicketStatus::Angenommen
                    && ! in_array($this->input('status'), [TicketStatus::Angenommen->value, TicketStatus::Abgeholt->value], true)
                    && ! $ticket->hasAgreedWork()) {
                    $validator->errors()->add('status', 'Bitte zuerst auf der Ticketseite die Arbeiten festlegen.');
                }
            },
        ];
    }

    /**
     * Only a real column change applies the column rules (parts, due date); a sub-status switch keeps them.
     */
    public function changesColumn(): bool
    {
        return $this->input('status') !== $this->ticket()->status->value;
    }

    /**
     * Moving a ticket into "teile" needs the expected delivery time.
     */
    public function ordersParts(): bool
    {
        return $this->changesColumn() && $this->input('status') === TicketStatus::Teile->value;
    }

    /**
     * Moving a ticket out of "teile" back into work needs a new promised date.
     */
    public function partsHaveArrived(): bool
    {
        return $this->ticket()->status === TicketStatus::Teile
            && in_array($this->input('status'), [TicketStatus::InArbeit->value, TicketStatus::Angenommen->value], true);
    }

    /**
     * A name sent along with a personal login is ignored, so nobody can sign for a colleague.
     */
    public function changedBy(): int
    {
        return $this->user()->role->isShared() ? $this->integer('changed_by') : $this->user()->id;
    }

    private function ticket(): Ticket
    {
        return $this->route('ticket');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'changed_by.required' => 'Bitte auswählen, wer den Status ändert.',
            'changed_by.exists' => 'Bitte einen Namen aus der Liste wählen.',
            'custom_status_id.exists' => 'Dieser Unterstatus passt nicht zur Spalte oder ist nicht mehr aktiv.',
            'parts_days.required' => 'Bitte Lieferzeit in Tagen eingeben (1–60).',
            'due_at.required' => 'Bitte neues Fertig-bis setzen (Teile sind da).',
        ];
    }
}

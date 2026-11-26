<?php

namespace App\Livewire\ClientService;

use App\Livewire\Forms\ClientServiceForm;
use App\Models\Client;
use App\Models\ClientService;
use App\Models\Product;
use Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class Form extends Component
{
    use AuthorizesRequests;

    public ClientServiceForm $form;

    public string $mode = 'create';

    #[On('load-client-service-form')]
    public function loadClientService(?int $id = null): void
    {
        $this->form->reset();
        $this->form->resetValidation();

        if ($id) {
            $this->mode = 'edit';
            $clientService = ClientService::findOrFail($id);
            $this->authorize('update', $clientService);
            $this->form->setClientService($clientService);
        } else {
            $this->mode = 'create';
            $this->authorize('create', ClientService::class);
            $this->form->started_at = today()->format('Y-m-d');
            $this->form->calculateExpiresAt();
        }
    }

    public function updatedFormStartedAt(): void
    {
        $this->form->calculateExpiresAt();
    }

    public function updatedFormBillingCycle(): void
    {
        $this->form->calculateExpiresAt();
    }

    public function updatedFormProductId(): void
    {
        $this->form->autoFillPrice();
    }

    public function save(): void
    {
        if ($this->mode === 'create') {
            $this->authorize('create', ClientService::class);
            $this->form->store();
        } else {
            $this->authorize('update', $this->form->clientService);
            $this->form->update();
        }

        Flux::modal('client-service-form-modal')->close();

        $this->dispatch('client-service-saved');

        Flux::toast($this->mode === 'create'
            ? 'Layanan berhasil ditambahkan.'
            : 'Layanan berhasil diperbarui.'
        );
    }

    public function render()
    {
        return view('livewire.client-service.form');
    }

    // Provided to views
    #[Computed]
    public function clients()
    {
        return Client::orderBy('name')->get(['id', 'name', 'company_name']);
    }

    #[Computed]
    public function products()
    {
        return Product::orderBy('name')->get(['id', 'name', 'default_price']);
    }
}

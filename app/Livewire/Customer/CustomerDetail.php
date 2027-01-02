<?php

namespace App\Livewire\Customer;

use App\Models\Customer;
use App\Models\ServiceOrder;
use App\Services\IndonesianPhone;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class CustomerDetail extends Component
{
    use WithPagination;

    public Customer $customer;

    public bool $showAddDeviceModal = false;

    public bool $showEditModal = false;

    // Customer Edit Fields
    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $address = '';

    public string $notes = '';

    // Device Form Fields
    public string $brand = '';

    public string $model = '';

    public string $color = '';

    public string $imei = '';

    public string $passcode = '';

    public string $device_notes = '';

    public function mount(string $id): void
    {
        $this->customer = Customer::with('devices')->findOrFail($id);
    }

    protected function rules(): array
    {
        return [
            'brand' => ['required', 'string', 'max:60'],
            'model' => ['required', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:50'],
            'imei' => ['nullable', 'string', 'max:30'],
            'passcode' => ['nullable', 'string', 'max:100'],
            'device_notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function openEditModal(): void
    {
        $this->name = $this->customer->name;
        $this->phone = IndonesianPhone::national($this->customer->phone);
        $this->email = $this->customer->email ?? '';
        $this->address = $this->customer->address ?? '';
        $this->notes = $this->customer->notes ?? '';
        $this->resetValidation();
        $this->showEditModal = true;
    }

    public function updateCustomer(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', new IndonesianPhone],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->customer->update($validated);
        $this->customer->refresh();
        $this->showEditModal = false;

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Pelanggan Diperbarui',
            'message' => 'Data pelanggan berhasil diperbarui.',
        ]);
    }

    public function openAddDeviceModal(): void
    {
        $this->reset(['brand', 'model', 'color', 'imei', 'passcode', 'device_notes']);
        $this->resetValidation();
        $this->showAddDeviceModal = true;
    }

    public function addDevice(): void
    {
        $this->validate();

        $device = $this->customer->devices()->create([
            'store_id' => $this->customer->store_id,
            'brand' => $this->brand,
            'model' => $this->model,
            'color' => $this->color ?: null,
            'imei' => $this->imei ?: null,
            'passcode' => $this->passcode ?: null,
            'notes' => $this->device_notes ?: null,
        ]);

        $this->showAddDeviceModal = false;
        $this->customer->load('devices');

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Perangkat Ditambahkan',
            'message' => "Perangkat {$device->device_name} berhasil ditautkan ke pelanggan.",
        ]);
    }

    public function deleteDevice(string $deviceId): void
    {
        $device = $this->customer->devices()->findOrFail($deviceId);
        $device->delete();

        $this->customer->load('devices');

        $this->dispatch('toast', [
            'type' => 'info',
            'title' => 'Perangkat Dihapus',
            'message' => 'Data perangkat berhasil dihapus dari profil pelanggan.',
        ]);
    }

    public function render()
    {
        $this->customer->loadMissing('devices');

        $serviceOrders = ServiceOrder::with(['device', 'technician'])
            ->where('customer_id', $this->customer->id)
            ->latest()
            ->paginate(10);

        return view('livewire.customer.customer-detail', [
            'serviceOrders' => $serviceOrders,
        ])
            ->layoutData([
                'title' => "Detail Pelanggan — {$this->customer->name}",
                'breadcrumbs' => [
                    ['label' => 'Pelanggan', 'url' => route('customers.index')],
                    ['label' => $this->customer->name],
                ],
            ]);
    }
}

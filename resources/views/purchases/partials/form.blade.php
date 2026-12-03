@php
    $existingPictures = $purchase->exists ? $purchase->pictureDocuments : collect();
    $existingCosts = $purchase->exists
        ? $purchase->modifyingCosts->map(fn ($cost) => [
            'reason' => $cost->reason,
            'cost' => number_format((float) $cost->cost, 2, '.', ''),
        ])->all()
        : [];

    $costRows = old('modifying_costs', $existingCosts);
    $vehicle = $purchase->vehicle;
    $selectedBrandId = old('brand_id', $vehicle?->brand_id);
    $selectedPaymentStatus = old('payment_status', $purchase->payment_status ?: 'unpaid');
    $selectedPaymentMethod = old('payment_method', $purchase->payment_method);
    $oldRemovePictureIds = collect(old('remove_picture_ids', []))->map(fn ($id) => (int) $id)->all();
    $oldRemoveDocuments = collect(old('remove_documents', []))->all();
    $showQuantityFields = $businessSetting->show_quantity_fields ?? true;
    $hasPictureErrors = $errors->has('pictures') || $errors->has('pictures.*');
    $firstPictureError = $errors->first('pictures') ?: $errors->first('pictures.*');

    if (empty($costRows)) {
        $costRows = [['reason' => '', 'cost' => '']];
    }
@endphp

<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title">Vehicle Information</h3>
    </div>
    <div class="card-body">
        @if ($brands->isEmpty())
            <div class="alert alert-warning">
                Create at least one brand before recording a purchase.
                @can('create brands')
                    <a href="{{ route('brands.create') }}" class="alert-link">Add brand</a>
                @endcan
            </div>
        @endif

        <div class="row g-3">
            <div class="col-md-4">
                <label for="brand_id" class="form-label">Brand</label>
                <select id="brand_id" name="brand_id" class="form-select @error('brand_id') is-invalid @enderror" required>
                    <option value="">Select brand</option>
                    @foreach ($brands as $brandOption)
                        <option value="{{ $brandOption->id }}" @selected((string) $selectedBrandId === (string) $brandOption->id)>
                            {{ $brandOption->name }}
                        </option>
                    @endforeach
                </select>
                @error('brand_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-5">
                <label for="vehicle_name" class="form-label">Vehicle / Bike Name</label>
                <input
                    type="text"
                    id="vehicle_name"
                    name="vehicle_name"
                    class="form-control @error('vehicle_name') is-invalid @enderror"
                    value="{{ old('vehicle_name', $vehicle?->name) }}"
                    placeholder="e.g., Honda CB Hornet 160R"
                    required
                >
                @error('vehicle_name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-3">
                <label for="vehicle_code" class="form-label">Vehicle Code</label>
                <input
                    type="text"
                    id="vehicle_code"
                    name="vehicle_code"
                    class="form-control @error('vehicle_code') is-invalid @enderror"
                    value="{{ old('vehicle_code', $vehicle?->code) }}"
                    placeholder="Optional code"
                >
                @error('vehicle_code')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label for="vehicle_model" class="form-label">Model</label>
                <input
                    type="text"
                    id="vehicle_model"
                    name="vehicle_model"
                    class="form-control @error('vehicle_model') is-invalid @enderror"
                    value="{{ old('vehicle_model', $vehicle?->model) }}"
                >
                @error('vehicle_model')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label for="vehicle_year" class="form-label">Year</label>
                <input
                    type="number"
                    id="vehicle_year"
                    name="vehicle_year"
                    min="1900"
                    max="2100"
                    class="form-control @error('vehicle_year') is-invalid @enderror"
                    value="{{ old('vehicle_year', $vehicle?->year) }}"
                >
                @error('vehicle_year')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label for="vehicle_color" class="form-label">Color</label>
                <input
                    type="text"
                    id="vehicle_color"
                    name="vehicle_color"
                    class="form-control @error('vehicle_color') is-invalid @enderror"
                    value="{{ old('vehicle_color', $vehicle?->color) }}"
                >
                @error('vehicle_color')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label for="vehicle_registration_number" class="form-label">Registration Number</label>
                <input
                    type="text"
                    id="vehicle_registration_number"
                    name="vehicle_registration_number"
                    class="form-control @error('vehicle_registration_number') is-invalid @enderror"
                    value="{{ old('vehicle_registration_number', $vehicle?->registration_number) }}"
                >
                @error('vehicle_registration_number')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label for="vehicle_engine_number" class="form-label">Engine Number</label>
                <input
                    type="text"
                    id="vehicle_engine_number"
                    name="vehicle_engine_number"
                    class="form-control @error('vehicle_engine_number') is-invalid @enderror"
                    value="{{ old('vehicle_engine_number', $vehicle?->engine_number) }}"
                >
                @error('vehicle_engine_number')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label for="vehicle_chassis_number" class="form-label">Chassis Number</label>
                <input
                    type="text"
                    id="vehicle_chassis_number"
                    name="vehicle_chassis_number"
                    class="form-control @error('vehicle_chassis_number') is-invalid @enderror"
                    value="{{ old('vehicle_chassis_number', $vehicle?->chassis_number) }}"
                >
                @error('vehicle_chassis_number')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>
</div>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Owner and Purchase Information</h3>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="name" class="form-label">Name</label>
                <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $purchase->name) }}" required>
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="father_name" class="form-label">Father's Name</label>
                <input type="text" id="father_name" name="father_name" class="form-control @error('father_name') is-invalid @enderror" value="{{ old('father_name', $purchase->father_name) }}">
                @error('father_name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label for="mobile_number" class="form-label">Mobile Number</label>
                <input type="text" id="mobile_number" name="mobile_number" class="form-control @error('mobile_number') is-invalid @enderror" value="{{ old('mobile_number', $purchase->mobile_number) }}">
                @error('mobile_number')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            @if ($showQuantityFields)
                <div class="col-md-2">
                    <label for="quantity" class="form-label">Quantity</label>
                    <input
                        type="number"
                        min="1"
                        step="1"
                        id="quantity"
                        name="quantity"
                        class="form-control @error('quantity') is-invalid @enderror"
                        value="{{ old('quantity', $purchase->quantity ?? 1) }}"
                        required
                    >
                    @error('quantity')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            @else
                <input type="hidden" id="quantity" name="quantity" value="{{ old('quantity', $purchase->quantity ?? 1) }}">
            @endif

            <div class="col-md-3">
                <label for="purchasing_date" class="form-label">Purchasing Date</label>
                <input
                    type="date"
                    id="purchasing_date"
                    name="purchasing_date"
                    class="form-control @error('purchasing_date') is-invalid @enderror"
                    value="{{ old('purchasing_date', $purchase->purchasing_date?->format('Y-m-d')) }}"
                    required
                >
                @error('purchasing_date')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-3">
                <label for="buying_price_from_owner" class="form-label">Buying Price from Owner</label>
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    id="buying_price_from_owner"
                    name="buying_price_from_owner"
                    class="form-control @error('buying_price_from_owner') is-invalid @enderror"
                    value="{{ old('buying_price_from_owner', $purchase->buying_price_from_owner) }}"
                    required
                >
                @error('buying_price_from_owner')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label for="payment_status" class="form-label">Payment Status</label>
                <select id="payment_status" name="payment_status" class="form-select @error('payment_status') is-invalid @enderror">
                    @foreach ($paymentStatusOptions as $value => $label)
                        <option value="{{ $value }}" @selected((string) $selectedPaymentStatus === (string) $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('payment_status')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label for="payment_method" class="form-label">Payment Method</label>
                <select id="payment_method" name="payment_method" class="form-select @error('payment_method') is-invalid @enderror">
                    <option value="">Select payment method</option>
                    @foreach ($paymentMethodOptions as $value => $label)
                        <option value="{{ $value }}" @selected((string) $selectedPaymentMethod === (string) $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('payment_method')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label for="address" class="form-label">Address</label>
                <textarea id="address" name="address" rows="3" class="form-control @error('address') is-invalid @enderror">{{ old('address', $purchase->address) }}</textarea>
                @error('address')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label for="payment_information" class="form-label">Payment Information</label>
                <textarea id="payment_information" name="payment_information" rows="3" class="form-control @error('payment_information') is-invalid @enderror" placeholder="Transaction id, account number, cheque details or other payment notes">{{ old('payment_information', $purchase->payment_information) }}</textarea>
                @error('payment_information')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label for="extra_additional_note" class="form-label">Extra Additional Note</label>
                <textarea id="extra_additional_note" name="extra_additional_note" rows="4" class="form-control @error('extra_additional_note') is-invalid @enderror">{{ old('extra_additional_note', $purchase->extra_additional_note) }}</textarea>
                @error('extra_additional_note')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>
</div>
<div class="card card-outline card-success">
    <div class="card-header">
        <h3 class="card-title">Vehicle Pictures and Documents</h3>
    </div>
    <div class="card-body">
        <div class="mb-4">
            <label for="pictures" class="form-label">Picture (Multi Pictures)</label>
            <input type="file" id="pictures" name="pictures[]" class="form-control {{ $hasPictureErrors ? 'is-invalid' : '' }}" accept="image/*" multiple>
            @if ($firstPictureError)
                <div class="invalid-feedback">{{ $firstPictureError }}</div>
            @endif
            <div class="form-text">Upload one or more vehicle photos.</div>
        </div>

        @if ($existingPictures->isNotEmpty())
            <div class="row g-3 mb-4">
                @foreach ($existingPictures as $picture)
                    <div class="col-md-3">
                        <div class="card h-100">
                            <img src="{{ $picture->url }}" alt="Purchase picture" class="card-img-top" style="height: 180px; object-fit: cover;">
                            <div class="card-body py-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="remove_picture_ids[]" value="{{ $picture->id }}" id="remove_picture_{{ $picture->id }}" @checked(in_array((int) $picture->id, $oldRemovePictureIds, true))>
                                    <label class="form-check-label small" for="remove_picture_{{ $picture->id }}">
                                        Remove picture
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="row g-3">
            @foreach ($singleDocumentTypes as $field => $label)
                @php
                    $document = $purchase->exists ? $purchase->documentFor($field) : null;
                @endphp

                <div class="col-md-6">
                    <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                    <input type="file" id="{{ $field }}" name="{{ $field }}" class="form-control @error($field) is-invalid @enderror" accept=".jpg,.jpeg,.png,.webp,.pdf">
                    @error($field)
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    @if ($document)
                        <div class="mt-2 d-flex justify-content-between align-items-center">
                            <a href="{{ $document->url }}" target="_blank" class="small">
                                Current file: {{ $document->original_name ?: basename($document->file_path) }}
                            </a>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="remove_documents[]" value="{{ $field }}" id="remove_{{ $field }}" @checked(in_array($field, $oldRemoveDocuments, true))>
                                <label class="form-check-label small" for="remove_{{ $field }}">Remove</label>
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="card card-outline card-warning">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Modifying Costs</h3>
        <button type="button" class="btn btn-sm btn-outline-primary" id="add-cost-row">
            <i class="bi bi-plus-circle me-1"></i>Add Cost
        </button>
    </div>
    <div class="card-body">
        <div id="cost-rows">
            @foreach ($costRows as $index => $costRow)
                <div class="row g-3 align-items-end cost-row mb-2">
                    <div class="col-md-7">
                        <label class="form-label">Reason</label>
                        <input type="text" name="modifying_costs[{{ $index }}][reason]" class="form-control @error("modifying_costs.{$index}.reason") is-invalid @enderror" value="{{ $costRow['reason'] ?? '' }}">
                        @error("modifying_costs.{$index}.reason")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Cost</label>
                        <input type="number" min="0" step="0.01" name="modifying_costs[{{ $index }}][cost]" class="form-control @error("modifying_costs.{$index}.cost") is-invalid @enderror" value="{{ $costRow['cost'] ?? '' }}">
                        @error("modifying_costs.{$index}.cost")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-1">
                        <button type="button" class="btn btn-outline-danger remove-cost-row w-100">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    <div class="card-footer d-flex justify-content-end gap-2">
        <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary" @disabled($brands->isEmpty())>
            <i class="bi bi-floppy me-1"></i>{{ $submitLabel }}
        </button>
    </div>
</div>

@push('scripts')
    <script>
        (() => {
            const container = document.getElementById('cost-rows');
            const addButton = document.getElementById('add-cost-row');

            if (!container || !addButton) {
                return;
            }

            const reindexRows = () => {
                [...container.querySelectorAll('.cost-row')].forEach((row, index) => {
                    const reasonInput = row.querySelector('input[name*="[reason]"]');
                    const costInput = row.querySelector('input[name*="[cost]"]');

                    reasonInput.name = `modifying_costs[${index}][reason]`;
                    costInput.name = `modifying_costs[${index}][cost]`;
                });
            };

            const bindRemoveButtons = () => {
                container.querySelectorAll('.remove-cost-row').forEach((button) => {
                    button.onclick = () => {
                        if (container.querySelectorAll('.cost-row').length === 1) {
                            container.querySelector('input[name*="[reason]"]').value = '';
                            container.querySelector('input[name*="[cost]"]').value = '';
                            return;
                        }

                        button.closest('.cost-row').remove();
                        reindexRows();
                    };
                });
            };

            addButton.addEventListener('click', () => {
                const index = container.querySelectorAll('.cost-row').length;
                const row = document.createElement('div');
                row.className = 'row g-3 align-items-end cost-row mb-2';
                row.innerHTML = `
                    <div class="col-md-7">
                        <label class="form-label">Reason</label>
                        <input type="text" name="modifying_costs[${index}][reason]" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Cost</label>
                        <input type="number" min="0" step="0.01" name="modifying_costs[${index}][cost]" class="form-control">
                    </div>
                    <div class="col-md-1">
                        <button type="button" class="btn btn-outline-danger remove-cost-row w-100">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                `;

                container.appendChild(row);
                bindRemoveButtons();
            });

            bindRemoveButtons();
        })();
    </script>
@endpush

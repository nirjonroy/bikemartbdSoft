@php
    $pictureDocument = $sell->exists ? $sell->documentFor('picture') : null;
    $singleDocumentTypes = collect($documentTypes)->except(['picture'])->all();
    $selectedVehicleId = $sell->exists
        ? old('vehicle_id', $sell->vehicle_id)
        : old('vehicle_id', request('vehicle_id'));
    $selectedVehicle = $vehicles->firstWhere('id', (int) $selectedVehicleId);
    $selectedPaymentStatus = old('payment_status', $sell->payment_status ?: 'unpaid');
    $selectedPaymentMethod = old('payment_method', $sell->payment_method);
    $oldRemoveDocuments = collect(old('remove_documents', []))->all();
    $showQuantityFields = $businessSetting->show_quantity_fields ?? true;
    $vehicleDetailsData = $vehicles
        ->map(fn ($vehicleOption) => [
            'id' => (int) $vehicleOption->id,
            'label' => $vehicleOption->display_name . ' | ' . $vehicleOption->brand->name,
            'search' => strtolower(implode(' ', array_filter([
                $vehicleOption->name,
                $vehicleOption->code,
                $vehicleOption->model,
                $vehicleOption->registration_number,
                $vehicleOption->engine_number,
                $vehicleOption->chassis_number,
                $vehicleOption->color,
                $vehicleOption->brand->name,
            ]))),
            'brand_name' => $vehicleOption->brand->name,
            'registration_number' => $vehicleOption->registration_number ?: 'Not added',
            'engine_number' => $vehicleOption->engine_number ?: 'Not added',
        ])
        ->values()
        ->all();
@endphp

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Customer and Sale Information</h3>
    </div>
    <div class="card-body">
        @if ($vehicles->isEmpty())
            <div class="alert alert-warning">
                No purchased vehicles are available yet.
                @can('create purchases')
                    <a href="{{ route('purchases.create') }}" class="alert-link">Record a purchase first</a> to add a vehicle.
                @endcan
            </div>
        @else
            <div class="alert alert-info">
                {{ $showQuantityFields ? 'Enter the sale quantity and customer details for the selected vehicle.' : 'Record the sale and customer details for the selected vehicle.' }}
            </div>
        @endif

        <div class="row g-3">
            <div class="col-md-6">
                <label for="vehicle_id" class="form-label">Vehicle / Product</label>
                <input
                    type="search"
                    id="vehicle_search"
                    class="form-control mb-2"
                    placeholder="Search by bike, brand, registration, engine, or chassis"
                    autocomplete="off"
                >
                <select id="vehicle_id" name="vehicle_id" class="form-select @error('vehicle_id') is-invalid @enderror" required>
                    <option value="">Select a vehicle</option>
                    @foreach ($vehicles as $vehicleOption)
                        <option value="{{ $vehicleOption->id }}" @selected((string) $selectedVehicleId === (string) $vehicleOption->id)>
                            {{ $vehicleOption->display_name }} | {{ $vehicleOption->brand->name }}
                        </option>
                    @endforeach
                </select>
                @error('vehicle_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label">Selected Vehicle Details</label>
                <div class="border rounded p-3 h-100 bg-light" id="selected-vehicle-details">
                    @if ($selectedVehicle)
                        <div class="fw-semibold">{{ $selectedVehicle->brand->name }}</div>
                        <div class="small text-muted">
                            Registration: {{ $selectedVehicle->registration_number ?: 'Not added' }} |
                            Engine: {{ $selectedVehicle->engine_number ?: 'Not added' }}
                        </div>
                    @else
                        <div class="text-muted">Select a vehicle to connect this sale record.</div>
                    @endif
                </div>
            </div>

            <div class="col-md-6">
                <label for="name" class="form-label">Name</label>
                <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $sell->name) }}" required>
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="father_name" class="form-label">Father's Name</label>
                <input type="text" id="father_name" name="father_name" class="form-control @error('father_name') is-invalid @enderror" value="{{ old('father_name', $sell->father_name) }}">
                @error('father_name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label for="mobile_number" class="form-label">Mobile Number</label>
                <input type="text" id="mobile_number" name="mobile_number" class="form-control @error('mobile_number') is-invalid @enderror" value="{{ old('mobile_number', $sell->mobile_number) }}">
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
                        value="{{ old('quantity', $sell->quantity ?? 1) }}"
                        required
                    >
                    @error('quantity')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            @else
                <input type="hidden" id="quantity" name="quantity" value="{{ old('quantity', $sell->quantity ?? 1) }}">
            @endif

            <div class="col-md-3">
                <label for="selling_date" class="form-label">Selling Date</label>
                <input
                    type="date"
                    id="selling_date"
                    name="selling_date"
                    class="form-control @error('selling_date') is-invalid @enderror"
                    value="{{ old('selling_date', $sell->selling_date?->format('Y-m-d')) }}"
                    required
                >
                @error('selling_date')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-3">
                <label for="selling_price_to_customer" class="form-label">Selling Price to Customer</label>
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    id="selling_price_to_customer"
                    name="selling_price_to_customer"
                    class="form-control @error('selling_price_to_customer') is-invalid @enderror"
                    value="{{ old('selling_price_to_customer', $sell->selling_price_to_customer) }}"
                    required
                >
                @error('selling_price_to_customer')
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
                <textarea id="address" name="address" rows="3" class="form-control @error('address') is-invalid @enderror">{{ old('address', $sell->address) }}</textarea>
                @error('address')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label for="payment_information" class="form-label">Payment Information</label>
                <textarea id="payment_information" name="payment_information" rows="3" class="form-control @error('payment_information') is-invalid @enderror" placeholder="Transaction id, account number, cheque details or other payment notes">{{ old('payment_information', $sell->payment_information) }}</textarea>
                @error('payment_information')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label for="extra_additional_note" class="form-label">Extra Additional Note</label>
                <textarea id="extra_additional_note" name="extra_additional_note" rows="4" class="form-control @error('extra_additional_note') is-invalid @enderror">{{ old('extra_additional_note', $sell->extra_additional_note) }}</textarea>
                @error('extra_additional_note')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>
</div>
<div class="card card-outline card-success">
    <div class="card-header">
        <h3 class="card-title">Picture and Documents</h3>
    </div>
    <div class="card-body">
        <div class="mb-4">
            <label for="picture" class="form-label">Picture</label>
            <input type="file" id="picture" name="picture" class="form-control @error('picture') is-invalid @enderror" accept="image/*">
            @error('picture')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror

            @if ($pictureDocument)
                <div class="mt-3 d-flex justify-content-between align-items-center">
                    <a href="{{ $pictureDocument->url }}" target="_blank" class="small">Current picture</a>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remove_documents[]" value="picture" id="remove_picture" @checked(in_array('picture', $oldRemoveDocuments, true))>
                        <label class="form-check-label small" for="remove_picture">Remove picture</label>
                    </div>
                </div>
                <div class="mt-2">
                    <img src="{{ $pictureDocument->url }}" alt="Sell picture" class="img-fluid rounded shadow-sm" style="max-height: 220px; object-fit: cover;">
                </div>
            @endif
        </div>

        <div class="row g-3">
            @foreach ($singleDocumentTypes as $field => $label)
                @php $document = $sell->exists ? $sell->documentFor($field) : null; @endphp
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
    <div class="card-footer d-flex justify-content-end gap-2">
        <a href="{{ route('sells.index') }}" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-floppy me-1"></i>{{ $submitLabel }}
        </button>
    </div>
</div>

@push('scripts')
    <script>
        (() => {
            const vehicleSelect = document.getElementById('vehicle_id');
            const vehicleSearch = document.getElementById('vehicle_search');
            const vehicleDetails = document.getElementById('selected-vehicle-details');
            const vehicles = @json($vehicleDetailsData);
            const vehicleMap = new Map(vehicles.map((vehicle) => [String(vehicle.id), vehicle]));

            if (!vehicleSelect || !vehicleDetails) {
                return;
            }

            const escapeHtml = (value) => {
                const div = document.createElement('div');
                div.textContent = value ?? '';
                return div.innerHTML;
            };

            const renderVehicleOptions = (query = '') => {
                const selectedId = String(vehicleSelect.value || '');
                const normalizedQuery = query.trim().toLowerCase();
                let results = normalizedQuery === ''
                    ? [...vehicles]
                    : vehicles.filter((vehicle) => (vehicle.search || '').includes(normalizedQuery));

                if (selectedId !== '' && !results.some((vehicle) => String(vehicle.id) === selectedId)) {
                    const selectedVehicle = vehicleMap.get(selectedId);
                    if (selectedVehicle) {
                        results = [selectedVehicle, ...results];
                    }
                }

                vehicleSelect.innerHTML = '';

                const placeholderOption = document.createElement('option');
                placeholderOption.value = '';
                placeholderOption.textContent = results.length > 0 ? 'Select a vehicle' : 'No vehicles match this search';
                vehicleSelect.appendChild(placeholderOption);

                results.forEach((vehicle) => {
                    const option = document.createElement('option');
                    option.value = String(vehicle.id);
                    option.textContent = vehicle.label;
                    option.selected = selectedId !== '' && selectedId === String(vehicle.id);
                    vehicleSelect.appendChild(option);
                });
            };

            const renderVehicleDetails = () => {
                const vehicle = vehicleMap.get(String(vehicleSelect.value || '')) || null;

                if (!vehicle) {
                    vehicleDetails.innerHTML = '<div class="text-muted">Select a vehicle to connect this sale record.</div>';
                    return;
                }

                vehicleDetails.innerHTML = `
                    <div class="fw-semibold">${escapeHtml(vehicle.brand_name)}</div>
                    <div class="small text-muted">
                        Registration: ${escapeHtml(vehicle.registration_number)} |
                        Engine: ${escapeHtml(vehicle.engine_number)}
                    </div>
                `;
            };

            if (vehicleSearch) {
                vehicleSearch.addEventListener('input', (event) => {
                    renderVehicleOptions(event.target.value);
                    renderVehicleDetails();
                });
            }

            vehicleSelect.addEventListener('change', renderVehicleDetails);
            renderVehicleOptions();
            renderVehicleDetails();
        })();
    </script>
@endpush

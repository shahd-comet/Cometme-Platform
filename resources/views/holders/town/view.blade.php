<style>
    .spanDetails {
        color: blue;
        font-size: 14px;
    }
</style> 
<div id="townHolderDetails" class="modal fade" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fs-5">
                    <span id="townHolderModalTitle"></span> Details
                </h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" 
                    aria-label="Close">
                </button>
            </div>
            <div class="modal-body">
                <div class="col-xl-12">
                    <div class="">
                        <ul class="timeline timeline-dashed mt-4">
                            <li class="timeline-item timeline-item-primary mb-4">
                                <span class="timeline-indicator timeline-indicator-primary">
                                    <i class="bx bx-user"></i>
                                </span>
                                <div class="timeline-event">
                                    <div>
                                        <div class="timeline-header border-bottom mb-3">
                                            <h6 class="mb-0">Personal 
                                                <span class="text-danger">Details</span>
                                            </h6>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-lg-6">
                                            <ul class="list-unstyled">
                                                <li class="d-flex justify-content-start align-items-center text-primary mb-3">
                                                    <i class="bx bx-user bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1">English Name</small>
                                                        <h6 class="mb-0" id="townHolderEnglishName"></h6>
                                                    </div>
                                                </li>
                                                <li class="d-flex justify-content-start align-items-center text-dark mb-3">
                                                    <i class="bx bx-user bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1">Arabic Name</small>
                                                        <h6 class="mb-0" id="townHolderArabicName"></h6>
                                                    </div>
                                                </li>
                                            </ul>
                                        </div>
                                        <div class="col-lg-6">
                                            <ul class="list-unstyled">
                                                <li class="d-flex justify-content-start align-items-center text-success mb-3">
                                                    <i class="bx bx-home bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1">Town</small>
                                                        <h6 class="mb-0" id="townHolder"></h6>
                                                    </div>
                                                </li>
                                                <li class="d-flex justify-content-start align-items-center text-danger mb-3">
                                                    <i class="bx bx-phone bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1">Phone Number</small>
                                                        <h6 class="mb-0" id="townHolderPhoneNumber"></h6>
                                                    </div>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </li>
                            <li class="timeline-item timeline-item-success mb-4">
    <span class="timeline-indicator timeline-indicator-success">
        <i class="bx bx-group"></i>
    </span>

    <div class="timeline-event">
        <div class="timeline-header border-bottom mb-3">
            <h6 class="mb-0">Beneficiaries Details</h6>
        </div>

        @php
            $townBeneficiaryDetails = [
                'number_of_people' => 'Total Beneficiaries',
                'number_of_male' => 'Male',
                'number_of_female' => 'Female',
                'number_of_adults' => 'Adults',
                'number_of_children' => 'Children',
                'school_students' => 'School Students',
                'university_students' => 'University Students',
            ];
        @endphp

        <div class="row">
            @foreach($townBeneficiaryDetails as $field => $label)
                <div class="col-lg-6 mb-3">
                    <div class="ps-3 border-start">
                        <small class="text-muted mb-1">{{ $label }}</small>
                        <h6
                            class="mb-0"
                            id="townHolderDetails_{{ $field }}"
                        >—</h6>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
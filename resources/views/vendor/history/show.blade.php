<style>
    .spanDetails {
        color: blue;
        font-size: 14px;
    }
</style>


<div id="viewVendingHistoryModal" class="modal fade" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fs-5">
                    <span id="vendingHistoryModalTitle"></span> Details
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
                                            <h6 class="mb-0">General
                                                <span class="text-primary">Details</span>
                                            </h6>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-lg-6">
                                            <ul class="list-unstyled">
                                                <li class="d-flex justify-content-start align-items-center text-primary mb-3">
                                                    <i class="bx bx-user bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1">Vending Point</small>
                                                        <h6 class="mb-0" id="vendingPointEnglishName"></h6>
                                                    </div>
                                                </li>

                                                <li class="d-flex justify-content-start align-items-center text-success mb-3">
                                                    <i class="bx bx-phone bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1">Phone Number</small>
                                                        <h6 class="mb-0" id="vendingPointPhoneNumber"></h6>
                                                    </div>
                                                </li>

                                                <li class="d-flex justify-content-start align-items-center text-secondary mb-3">
                                                    <i class="bx bx-map-pin bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1">Region</small>
                                                        <h6 class="mb-0" id="vendingPointRegion"></h6>
                                                    </div>
                                                </li>

                                                <li class="d-flex justify-content-start align-items-center text-warning mb-3">
                                                    <i class="bx bx-circle bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1">Vendor Username</small>
                                                        <h6 class="mb-0" id="vendingPointUsername"></h6>
                                                    </div>
                                                </li>
                                            </ul>
                                        </div>

                                        <div class="col-lg-6">
                                            <ul class="list-unstyled">
                                                <li class="d-flex justify-content-start align-items-center text-info mb-3">
                                                    <i class="bx bx-user bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1">Arabic Name</small>
                                                        <h6 class="mb-0" id="vendingPointArabicName"></h6>
                                                    </div>
                                                </li>

                                                <li class="d-flex justify-content-start align-items-center text-danger mb-3">
                                                    <i class="bx bx-phone bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1">Additional Phone Number</small>
                                                        <h6 class="mb-0" id="vendingPointAdditionalphoneNumber"></h6>
                                                    </div>
                                                </li>

                                                <li class="d-flex justify-content-start align-items-center text-dark mb-3">
                                                    <i class="bx bx-map bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1">Location</small>
                                                        <h6 class="mb-0" id="vendingPointLocation"></h6>
                                                    </div>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </li>
                            <li class="timeline-item timeline-item-success mb-4">
                                <span class="timeline-indicator timeline-indicator-success">
                                    <i class="bx bx-shekel"></i>
                                </span>

                                <div class="timeline-event">
                                    <div>
                                        <div class="timeline-header border-bottom mb-3">
                                            <h6 class="mb-0">Vending History 
                                                <span class="text-success">Details</span>
                                            </h6>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-lg-6">
                                            <ul class="list-unstyled">
                                                <li class="d-flex justify-content-start align-items-center text-primary mb-3">
                                                    <i class="bx bx-calendar bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1">Visit Date</small>
                                                        <h6 class="mb-0" id="vendingPointVisitDate"></h6>
                                                    </div>
                                                </li>

                                                <li class="d-flex justify-content-start align-items-center text-success mb-3">
                                                    <i class="bx bx-calendar bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1">Visit Date From</small>
                                                        <h6 class="mb-0" id="vendingPointVisitFrom"></h6>
                                                    </div>
                                                </li>

                                                <li class="d-flex justify-content-start align-items-center text-warning mb-3">
                                                    <i class="bx bx-shekel bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1">Total Amount</small>
                                                        <h6 class="mb-0" id="vendingPointTotalAmount"></h6>
                                                    </div>
                                                </li>

                                                <li class="d-flex justify-content-start align-items-center text-danger mb-3">
                                                    <i class="bx bx-hourglass bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1">Remaining Balance</small>
                                                        <h6 class="mb-0" id="vendingPointRemainingBalance"></h6>
                                                    </div>
                                                </li>

                                                <li class="d-flex justify-content-start align-items-center text-info mb-3">
                                                    <i class="bx bx-receipt bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1">Receive Number: </small>
                                                        <h6 class="mb-0" id="vendingHistoryReceiveNumber"></h6>
                                                    </div>
                                                </li>
                                            </ul>
                                        </div>

                                        <div class="col-lg-6">
                                            <ul class="list-unstyled">
                                                <li class="d-flex justify-content-start align-items-center text-warning mb-3">
                                                    <i class="bx bx-user bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1">Visit By</small>
                                                        <h6 class="mb-0" id="vendingPointVisitBy"></h6>
                                                    </div>
                                                </li>

                                                <li class="d-flex justify-content-start align-items-center text-secondary mb-3">
                                                    <i class="bx bx-calendar bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1">Visit Date To</small>
                                                        <h6 class="mb-0" id="vendingPointVisitTo"></h6>
                                                    </div>
                                                </li>
                                                <li class="d-flex justify-content-start align-items-center text-info mb-3">
                                                    <i class="bx bx-box bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1">Amount Collected</small>
                                                        <h6 class="mb-0" id="vendingPointAmountCollected"></h6>
                                                    </div>
                                                </li>
                                                <li class="d-flex justify-content-start align-items-center text-primary mb-3">
                                                    <i class="bx bx-history bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1">Old Amount</small>
                                                        <h6 class="mb-0" id="vendingPointOldAmount"></h6>
                                                    </div>
                                                </li>

                                                <li class="d-flex justify-content-start align-items-center text-dark mb-3">
                                                    <i class="bx bx-text bx-sm me-3"></i>
                                                    <div class="ps-3 border-start">
                                                        <small class="text-muted mb-1"> Notes: </small>
                                                        <h6 class="mb-0" id="vendingHistoryNotes"></h6>
                                                    </div>
                                                </li>
                                            </ul>
                                        </div>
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
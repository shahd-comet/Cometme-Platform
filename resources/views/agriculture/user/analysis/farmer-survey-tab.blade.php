<div class="tab-pane fade" id="farmer-surveys" role="tabpanel"
    aria-labelledby="monitoringSurveys-tab">
    @if(Auth::guard('user')->user()->user_type_id == 1 ||
        Auth::guard('user')->user()->user_type_id == 2 ||
        Auth::guard('user')->user()->user_type_id == 14)

    @endif

    @include('agriculture.survey.tab')


</div>

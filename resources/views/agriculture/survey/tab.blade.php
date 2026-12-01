<div id="farmerSurveyDashboard" class="my-3" data-endpoint="{{ route('agriculture-survey.index') }}">
    <style>
        #farmerSurveyDashboard .survey-stat { font-size: 2rem; font-weight: 700; }
        #farmerSurveyDashboard .survey-chart { height: 310px; position: relative; }
        #farmerSurveyDashboard .survey-scroll { overflow-x: auto; }
        #farmerSurveyDashboard .survey-chart-wide { min-width: 600px; }
        #farmerSurveyDashboard .survey-name { white-space: normal; text-align: start; }
    </style>
    <div class="text-muted small mb-2" aria-live="polite" data-survey-status></div>
    <div data-survey-content></div>
</div>
@include('agriculture.survey.tab-script')

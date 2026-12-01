<?php

namespace App\Imports\Agriculture;

use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

use App\Models\User;
use App\Models\Community;
use App\Models\Household;
use App\Models\AgricultureHolder;
use App\Models\AgricultureMonitoringSurvey;
use App\Models\AgricultureMonitoringSurveyAnswer;


class ImportAgricultureMonitoringSurvey implements ToModel, WithHeadingRow
{

    public function model(array $row)
    {
        // Get data from KOBO 
        if($row["select_community"]) { 

            $community = Community::where("english_name", $row["select_community"])->first();
            $household = Household::where('comet_id', $row["select_household_name"])->first();
            $costReduced = $row["select_cost_reduced"];

            $reg_date = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($row['submission_time']);

            $cleanName = preg_replace('/\d/', '', $row["submitted_by"]);  
            $user = User::where('name', 'like', '%' . $cleanName . '%')->first();

            if($household) {

                $agricultureHolder = AgricultureHolder::where("household_id", $household->id)->first();

                if($agricultureHolder) {

                    $existingValue = AgricultureMonitoringSurvey::where("kobo_uid", $row["id"])->first();

                    if(!$existingValue) {

                        $agricultureMonitoringSurvey = new AgricultureMonitoringSurvey();
                        $agricultureMonitoringSurvey->agriculture_holder_id = $agricultureHolder->id;
                        $agricultureMonitoringSurvey->kobo_uid = $row["id"];
                        if($user) $agricultureMonitoringSurvey->user_id = $user->id;
                        $agricultureMonitoringSurvey->notes = $row["agriculture_survey_notes"];
                        $agricultureMonitoringSurvey->question = "Has the cost of animal feed for your household decreased compared to before?";
                        $agricultureMonitoringSurvey->answer = $row["select_cost_reduced"];
                        $agricultureMonitoringSurvey->submission_time = $reg_date->format('Y-m-d H:i:s');
                        $agricultureMonitoringSurvey->save();

                        if($row["select_cost_reduced"] == "Yes") {

                            if($row["select_cost_reduced_reasons1"] == 1) {

                                $agricultureMonitoringSurveyAnswer = new AgricultureMonitoringSurveyAnswer();
                                $agricultureMonitoringSurveyAnswer->agriculture_monitoring_survey_id = $agricultureMonitoringSurvey->id;
                                $agricultureMonitoringSurveyAnswer->answer = "Buying smaller quantities of feed";
                                $agricultureMonitoringSurveyAnswer->save();
                            }

                            if($row["select_cost_reduced_reasons2"] == 2) {

                                $agricultureMonitoringSurveyAnswer = new AgricultureMonitoringSurveyAnswer();
                                $agricultureMonitoringSurveyAnswer->agriculture_monitoring_survey_id = $agricultureMonitoringSurvey->id;
                                $agricultureMonitoringSurveyAnswer->answer = "Switching to cheaper feed types";
                                $agricultureMonitoringSurveyAnswer->save();
                            }

                            if($row["select_cost_reduced_reasons3"] == 1) {

                                $agricultureMonitoringSurveyAnswer = new AgricultureMonitoringSurveyAnswer();
                                $agricultureMonitoringSurveyAnswer->agriculture_monitoring_survey_id = $agricultureMonitoringSurvey->id;
                                $agricultureMonitoringSurveyAnswer->answer = "Market prices of feed decreased";
                                $agricultureMonitoringSurveyAnswer->save();
                            }

                            if($row["select_cost_reduced_reasons4"] == 1) {

                                $agricultureMonitoringSurveyAnswer = new AgricultureMonitoringSurveyAnswer();
                                $agricultureMonitoringSurveyAnswer->agriculture_monitoring_survey_id = $agricultureMonitoringSurvey->id;
                                $agricultureMonitoringSurveyAnswer->answer = "Reduced need for supplements";
                                $agricultureMonitoringSurveyAnswer->save();
                            }

                            if($row["select_cost_reduced_reasonsother"] == 1) {

                                $agricultureMonitoringSurveyAnswer = new AgricultureMonitoringSurveyAnswer();
                                $agricultureMonitoringSurveyAnswer->agriculture_monitoring_survey_id = $agricultureMonitoringSurvey->id;
                                $agricultureMonitoringSurveyAnswer->answer = "Other";
                                $agricultureMonitoringSurveyAnswer->notes = $row["other_reduced_reasons"];
                                $agricultureMonitoringSurveyAnswer->save();
                            }
                        } else if($row["select_cost_reduced"] == "No") {

                            if($row["select_cost_not_reduced_reasons1"] == 1) {

                                $agricultureMonitoringSurveyAnswer = new AgricultureMonitoringSurveyAnswer();
                                $agricultureMonitoringSurveyAnswer->agriculture_monitoring_survey_id = $agricultureMonitoringSurvey->id;
                                $agricultureMonitoringSurveyAnswer->answer = "Buying smaller quantities of feed";
                                $agricultureMonitoringSurveyAnswer->save();
                            }

                            if($row["select_cost_not_reduced_reasons2"] == 2) {

                                $agricultureMonitoringSurveyAnswer = new AgricultureMonitoringSurveyAnswer();
                                $agricultureMonitoringSurveyAnswer->agriculture_monitoring_survey_id = $agricultureMonitoringSurvey->id;
                                $agricultureMonitoringSurveyAnswer->answer = "Switching to cheaper feed types";
                                $agricultureMonitoringSurveyAnswer->save();
                            }

                            if($row["select_cost_not_reduced_reasons3"] == 1) {

                                $agricultureMonitoringSurveyAnswer = new AgricultureMonitoringSurveyAnswer();
                                $agricultureMonitoringSurveyAnswer->agriculture_monitoring_survey_id = $agricultureMonitoringSurvey->id;
                                $agricultureMonitoringSurveyAnswer->answer = "Market prices of feed decreased";
                                $agricultureMonitoringSurveyAnswer->save();
                            }

                            if($row["select_cost_not_reduced_reasons4"] == 1) {

                                $agricultureMonitoringSurveyAnswer = new AgricultureMonitoringSurveyAnswer();
                                $agricultureMonitoringSurveyAnswer->agriculture_monitoring_survey_id = $agricultureMonitoringSurvey->id;
                                $agricultureMonitoringSurveyAnswer->answer = "Reduced need for supplements";
                                $agricultureMonitoringSurveyAnswer->save();
                            }

                            if($row["select_cost_not_reduced_reasonsother"] == 1) {

                                $agricultureMonitoringSurveyAnswer = new AgricultureMonitoringSurveyAnswer();
                                $agricultureMonitoringSurveyAnswer->agriculture_monitoring_survey_id = $agricultureMonitoringSurvey->id;
                                $agricultureMonitoringSurveyAnswer->answer = "Other";
                                $agricultureMonitoringSurveyAnswer->notes = $row["other_not_reduced_reasons"];
                                $agricultureMonitoringSurveyAnswer->save();
                            }
                        }
                    }
                }
            }
        }
    }
}
<?php

namespace App\Imports;

use App\Models\User;
use App\Models\Community;
use App\Models\Compound;
use App\Models\Household;
use App\Models\Town;
use App\Models\WorkshopType;
use App\Models\WorkshopCommunity;
use App\Models\WorkshopCommunityCoTrainer;
use App\Models\WorkshopGroupHousehold;
use App\Models\WorkshopMultipleLocation;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ImportWorkshops implements ToModel, WithHeadingRow
{
    /**
     * Read a value using alternative heading names.
     */
    private function value(array $row, array $keys, $default = null)
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row) && $row[$key] !== null) {
                return $row[$key];
            }
        }

        return $default;
    }

    /**
     * Convert Kobo date / Excel date to Y-m-d.
     */
    private function formatDate($value)
    {
        if (empty($value)) {
            throw new \RuntimeException('Workshop date is missing.');
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->format('Y-m-d');
        }

        if (is_numeric($value)) {
            return ExcelDate::excelToDateTimeObject(
                (float) $value
            )->format('Y-m-d');
        }

        return Carbon::parse($value)->format('Y-m-d');
    }

    /**
     * Convert Kobo multi-select values into an array.
     */
    private function splitValues($value)
    {
        if (empty($value)) {
            return [];
        }

        $values = preg_split(
            '/[\s,;]+/',
            trim((string) $value),
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        return array_unique($values ?: []);
    }

    /**
     * Find a user by name.
     */
    private function findUserByName($name)
    {
        $name = trim((string) $name);

        if ($name === '') {
            return null;
        }
   
        // partial match.
        $user = User::where('name', 'like', '%' . $name. '%')->first(); 

        if ($user) {
            return $user;
        }
    }

    /**
     * Find the Kobo submitter.
     *
     * Laravel Excel may normalize "_submitted_by"
     * to "submitted_by", depending on heading formatter.
     */
    private function findSubmitter(array $row)
    {
        $username = trim((string) $this->value(
            $row,
            ['submitted_by', '_submitted_by'],
            ''
        ));

        if ($username === '') {
            return null;
        }

        $fullName = str_replace('_', ' ', $username);

        $user = User::where('name', $fullName)->first();

        if (!$user) {
            $user = User::where(
                'name',
                'like',
                '%' . $fullName . '%'
            )->first();
        }

        if (!$user) {
            $firstName = explode('_', $username)[0];

            $user = User::where(
                'name',
                'like',
                $firstName . '%'
            )->first();
        }

        return $user;
    }

    /**
     * Create the main workshop record.
     */
    private function createWorkshop(
        array $row,
        $workshopType,
        $leadBy,
        $submittedBy,
        $household,
        $workshopDate,
        $numberOfHours,
        $numberOfMale,
        $numberOfFemale,
        $numberOfYouth,
        $workshopPlace
    ) {
        $workshop = new WorkshopCommunity();

        $workshop->is_archived = 0;

        $workshop->workshop_type_id = $workshopType->id;

        $workshop->date = $workshopDate;

        $workshop->number_of_hours = $numberOfHours;

        $workshop->number_of_male = $numberOfMale;

        $workshop->number_of_female = $numberOfFemale;

        $workshop->number_of_youth = $numberOfYouth;

        $workshop->workshop_place = $workshopPlace;

        $workshop->lead_by = $leadBy->id;

        $workshop->submitted_by = $submittedBy->id;

        if ($household) {
            $workshop->household_id = $household->id;
        }

        $lawyer = $this->value($row, ['lawyer']);

        $workshop->lawyer = !empty($lawyer)
            ? trim($lawyer)
            : null;

        $notes = $this->value(
            $row,
            ['workshop_notes', 'notes']
        );

        $workshop->notes = !empty($notes)
            ? trim(htmlspecialchars($notes, ENT_QUOTES, 'UTF-8'))
            : null;

        $feedback = $this->value($row, ['feedback']);

        $workshop->stories = !empty($feedback)
            ? trim(htmlspecialchars($feedback, ENT_QUOTES, 'UTF-8'))
            : null;

        $workshop->save();

        return $workshop;
    }

    /**
     * Attach multiple communities to a workshop.
     *
     * The Kobo export provides community database IDs.
     */
    private function attachMultipleCommunities(
        WorkshopCommunity $workshop,
        $values
    ) {
        foreach ($this->splitValues($values) as $communityId) {

            $community = Community::find(trim($communityId));

            if (!$community) {
                Log::warning('Workshop import: Community not found', [
                    'community_id' => $communityId,
                    'workshop_id' => $workshop->id,
                ]);

                continue;
            }

            $exists = WorkshopMultipleLocation::where(
                'is_archived',
                0
            )
                ->where('workshop_community_id', $workshop->id)
                ->where('community_id', $community->id)
                ->exists();

            if ($exists) {
                continue;
            }

            $location = new WorkshopMultipleLocation();

            $location->is_archived = 0;
            $location->workshop_community_id = $workshop->id;
            $location->community_id = $community->id;

            $location->save();
        }
    }

    /**
     * Attach multiple towns to a workshop.
     *
     * Kobo provides town comet_id values.
     */
    private function attachMultipleTowns(
        WorkshopCommunity $workshop,
        $values
    ) {
        foreach ($this->splitValues($values) as $townId) {

            $town = Town::where(
                'comet_id',
                trim($townId)
            )->first();

            if (!$town) {
                Log::warning('Workshop import: Town not found', [
                    'town_comet_id' => $townId,
                    'workshop_id' => $workshop->id,
                ]);

                continue;
            }

            $exists = WorkshopMultipleLocation::where(
                'is_archived',
                0
            )
                ->where('workshop_community_id', $workshop->id)
                ->where('town_id', $town->id)
                ->exists();

            if ($exists) {
                continue;
            }

            $location = new WorkshopMultipleLocation();

            $location->is_archived = 0;
            $location->workshop_community_id = $workshop->id;
            $location->town_id = $town->id;

            $location->save();
        }
    }

    /**
     * Attach co-trainers using their email addresses.
     */
    private function attachCoTrainers(
        WorkshopCommunity $workshop,
        $values
    ) {
        foreach ($this->splitValues($values) as $email) {

            $email = trim($email);

            $coTrainer = User::where(
                'email',
                $email
            )->first();

            if (!$coTrainer) {
                Log::warning('Workshop import: Co-trainer not found', [
                    'email' => $email,
                    'workshop_id' => $workshop->id,
                ]);

                continue;
            }

            $exists = WorkshopCommunityCoTrainer::where(
                'is_archived',
                0
            )
                ->where('workshop_community_id', $workshop->id)
                ->where('user_id', $coTrainer->id)
                ->exists();

            if ($exists) {
                continue;
            }

            $record = new WorkshopCommunityCoTrainer();

            $record->is_archived = 0;
            $record->workshop_community_id = $workshop->id;
            $record->user_id = $coTrainer->id;

            $record->save();
        }
    }

    /**
     * Attach group households.
     */
    private function attachGroupHouseholds(
        WorkshopCommunity $workshop,
        $values
    ) {
        foreach ($this->splitValues($values) as $cometId) {

            $household = Household::where(
                'comet_id',
                trim($cometId)
            )->first();

            if (!$household) {
                Log::warning('Workshop import: Household not found', [
                    'comet_id' => $cometId,
                    'workshop_id' => $workshop->id,
                ]);

                continue;
            }

            $exists = WorkshopGroupHousehold::where(
                'workshop_community_id',
                $workshop->id
            )
                ->where('household_id', $household->id)
                ->exists();

            if ($exists) {
                continue;
            }

            $record = new WorkshopGroupHousehold();

            $record->workshop_community_id = $workshop->id;
            $record->household_id = $household->id;

            $record->save();
        }
    }

    /**
     * Import one Kobo submission.
     */
    public function model(array $row)
    {
        $submissionId = $this->value($row, ['_id', 'id']);

        try {

            return DB::transaction(function () use (
                $row,
                $submissionId
            ) {

                /*
                 * 1. Validate workshop type.
                 */

                $coverage = strtolower(trim((string) $this->value(
                    $row,
                    ['workshop_coverage'],
                    ''
                )));

                
                $locationType = strtolower(trim((string) $this->value(
                    $row,
                    ['select_community_town'],
                    ''
                )));

                if (!in_array($coverage, ['single', 'multiple'], true)) {
                    throw new \RuntimeException(
                        'Invalid workshop coverage: ' . $coverage
                    );
                }

                if (!in_array($locationType, ['community', 'town'], true)) {
                    throw new \RuntimeException(
                        'Invalid location type: ' . $locationType
                    );
                }

                $typeName = trim((string) $this->value(
                    $row,
                    ['select_workshop_type'],
                    ''
                ));

                $workshopType = WorkshopType::where(
                    'unique_name',
                    $typeName
                )->first();

                if (!$workshopType) {
                    throw new \RuntimeException(
                        'Workshop type not found: ' . $typeName
                    );
                }

                $workshopPlace = null;
                $workshopPlace = $row['workshop_place'];

                /*
                 * 2. Get lead trainer.
                 */

                $cleanName = preg_replace(
                    '/\d/',
                    '',
                    $row['select_lead_by'] ?? ''
                );

                $cleanName = trim($cleanName);


                $leadBy = $this->findUserByName($cleanName);

                if (!$leadBy) {
                    throw new \RuntimeException(
                        'Lead trainer not found: ' . $leadName
                    );
                }

                /*
                 * 3. Get submitting user.
                 */

                $submittedBy = $this->findSubmitter($row);

                if (!$submittedBy) {
                    throw new \RuntimeException(
                        'Submitting user not found. Kobo value: ' .
                        $this->value(
                            $row,
                            ['submitted_by', '_submitted_by'],
                            'EMPTY'
                        )
                    );
                }

                /*
                 * 4. Get date and attendance information.
                 */

                $workshopDate = $this->formatDate(
                    $this->value($row, ['workshop_date'])
                );

                $individual = trim((string) $this->value(
                    $row,
                    ['select_individual'],
                    ''
                ));

                $numberOfMale = 0;
                $numberOfFemale = 0;
                $numberOfYouth = 0;

                if (strcasecmp($individual, 'No') === 0) {

                    $numberOfMale = (int) $this->value(
                        $row,
                        ['attendance_male'],
                        0
                    );

                    $numberOfFemale = (int) $this->value(
                        $row,
                        ['attendance_female'],
                        0
                    );

                    $numberOfYouth = (int) $this->value(
                        $row,
                        ['attendance_youth'],
                        0
                    );
                }

                $numberOfHours = (int) $this->value(
                    $row,
                    ['workshop_hours'],
                    0
                );

                /*
                 * 5. Get individual household if applicable.
                 */

                $household = null;

                if (strcasecmp($individual, 'Yes') === 0) {

                    $householdCometId = trim((string) $this->value(
                        $row,
                        ['select_household_individual'],
                        ''
                    ));

                    if ($householdCometId !== '') {

                        $household = Household::where(
                            'comet_id',
                            $householdCometId
                        )->first();

                        if (!$household) {
                            throw new \RuntimeException(
                                'Individual household not found: ' .
                                $householdCometId
                            );
                        }
                    }
                }

                /*
                 * 6. Create the workshop and its locations.
                 */

                $workshopCommunity = null;

                if ($coverage === 'single') {

                    if ($locationType === 'community') {

                        $communityName = trim((string) $this->value(
                            $row,
                            ['select_community'],
                            ''
                        ));

                        $community = Community::where(
                            'english_name',
                            $communityName
                        )->first();

                        if (!$community) {
                            throw new \RuntimeException(
                                'Community not found: ' . $communityName
                            );
                        }

                        $compoundName = trim((string) $this->value(
                            $row,
                            ['select_compound'],
                            ''
                        ));

                        $compound = null;

                        if ($compoundName !== '') {

                            $compound = Compound::where(
                                'english_name',
                                $compoundName
                            )->first();

                            if (!$compound) {
                                throw new \RuntimeException(
                                    'Compound not found: ' . $compoundName
                                );
                            }
                        }

                        $workshopCommunity = $this->createWorkshop(
                            $row,
                            $workshopType,
                            $leadBy,
                            $submittedBy,
                            $household,
                            $workshopDate,
                            $numberOfHours,
                            $numberOfMale,
                            $numberOfFemale,
                            $numberOfYouth,
                            $workshopPlace
                        );

                        $workshopCommunity->community_id = $community->id;
                        $workshopCommunity->compound_id =
                            $compound ? $compound->id : null;

                        $workshopCommunity->save();

                    } elseif ($locationType === 'town') {

                        $townCometId = trim((string) $this->value(
                            $row,
                            ['select_town'],
                            ''
                        ));

                        $town = Town::where(
                            'comet_id',
                            $townCometId
                        )->first();

                        if (!$town) {
                            throw new \RuntimeException(
                                'Town not found: ' . $townCometId
                            );
                        }

                        $workshopCommunity = $this->createWorkshop(
                            $row,
                            $workshopType,
                            $leadBy,
                            $submittedBy,
                            $household,
                            $workshopDate,
                            $numberOfHours,
                            $numberOfMale,
                            $numberOfFemale,
                            $numberOfYouth,
                            $workshopPlace
                        );

                        $workshopCommunity->town_id = $town->id;

                        $workshopCommunity->save();
                    }

                } elseif ($coverage === 'multiple') {

                    $workshopCommunity = $this->createWorkshop(
                        $row,
                        $workshopType,
                        $leadBy,
                        $submittedBy,
                        $household,
                        $workshopDate,
                        $numberOfHours,
                        $numberOfMale,
                        $numberOfFemale,
                        $numberOfYouth,
                        $workshopPlace
                    );

                    if ($locationType === 'community') {

                        $this->attachMultipleCommunities(
                            $workshopCommunity,
                            $this->value($row, ['multiple_communities'])
                        );

                    } elseif ($locationType === 'town') {

                        $this->attachMultipleTowns(
                            $workshopCommunity,
                            $this->value($row, ['multiple_towns'])
                        );
                    }
                }

                /*
                 * 7. Validate that a workshop was created.
                 */

                if (!$workshopCommunity || !$workshopCommunity->id) {
                    throw new \RuntimeException(
                        'Workshop record was not created.'
                    );
                }

                /*
                 * 8. Attach co-trainers.
                 */

                $this->attachCoTrainers(
                    $workshopCommunity,
                    $this->value($row, ['select_co_trainer'])
                );

                /*
                 * 9. Attach group households.
                 */

                if (strcasecmp($individual, 'No') === 0) {

                    $this->attachGroupHouseholds(
                        $workshopCommunity,
                        $this->value($row, ['select_household_name'])
                    );
                }

                Log::info('Workshop imported successfully', [
                    'submission_id' => $submissionId,
                    'workshop_id' => $workshopCommunity->id,
                ]);

                return $workshopCommunity;
            });

        } catch (\Throwable $e) {

            Log::error('Workshop import failed', [
                'submission_id' => $submissionId,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return null;
        }
    }
}

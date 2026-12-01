<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AgricultureFeedMixtureNutrition extends Model
{
    use HasFactory;
    protected $table = 'agriculture_feed_mixture_nutritions';

    protected $fillable = [
        'is_archived',
        'agriculture_feed_mixture_id',
        'animal_type_id',
        'animal_number',
        'feed_item_id',
        'amount_unit_id',
        'amount',
        'protein',
        'calcium',
        'phosphorus',
        'sodium',
        'notes',];

        function agricultureFeedMixture()
        {
            return $this->belongsTo(AgricultureFeedMixture::class);
        }
        public function animalType()
        {
            return $this->belongsTo(AnimalType::class);
        }
        public function feedItem()
        {
            return $this->belongsTo(FeedItem::class);
        }
        public function amountUnit()
        {
            return $this->belongsTo(AmountUnit::class);
        }
}

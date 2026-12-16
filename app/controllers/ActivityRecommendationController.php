<?php
class ActivityRecommendationController
{
    private ActivityRecommendation $recommendation;

    public function __construct(ActivityRecommendation $recommendation) { $this->recommendation = $recommendation; }

    public function read(int $userId): array
    {
        try {
            return ['ok'=>true,'message'=>'','status'=>200] + $this->recommendation->read($userId);
        } catch (Throwable $error) {
            error_log('Volunova recommendations: ' . $error->getMessage());
            return ['ok'=>false,'message'=>'Rekomendasi belum dapat dimuat. Silakan coba lagi.','code'=>'RECOMMENDATION_FAILED','status'=>500];
        }
    }
}

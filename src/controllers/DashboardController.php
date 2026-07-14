<?php

class DashboardController
{
    public function __construct(private DashboardStats $stats)
    {
    }

    public function summary(): array
    {
        return ['status' => 200, 'body' => ['success' => true, 'data' => [
            'totals' => $this->stats->totals(),
            'equipment_by_status' => $this->stats->equipmentByStatus(),
            'calibration_due' => $this->stats->calibrationDueBreakdown(),
            'calibration_result' => $this->stats->calibrationResultBreakdown(),
            'due_list' => $this->stats->dueList(),
        ]]];
    }
}

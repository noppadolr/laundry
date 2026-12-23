<?php

namespace App\Enums;

/**
 * The permission matrix of the system. Every ability is registered as a Gate.
 */
enum Ability: string
{
    case RecordWork = 'record-work';
    case ViewBoard = 'view-board';
    case ChangeMachineStatus = 'change-machine-status';
    case ManageAttendance = 'manage-attendance';
    case ReviewRecords = 'review-records';
    case ViewHistory = 'view-history';
    case ManagePrograms = 'manage-programs';
    case ApprovePrograms = 'approve-programs';
    case ViewDashboard = 'view-dashboard';
    case ExportDashboard = 'export-dashboard';
    case ManageSystem = 'manage-system';
    case RequestLinen = 'request-linen';
    case ViewStock = 'view-stock';
    case RecordStock = 'record-stock';
    case ManageStock = 'manage-stock';

    /**
     * @return array<int, UserRole>
     */
    public function roles(): array
    {
        return match ($this) {
            self::RecordWork, self::RecordStock => [UserRole::Staff, UserRole::Supervisor],
            self::ViewBoard => [UserRole::Staff, UserRole::Supervisor, UserRole::InfectionControl, UserRole::Admin],
            self::ChangeMachineStatus => [UserRole::Supervisor, UserRole::Admin],
            self::ManageAttendance, self::ReviewRecords, self::ManageStock => [UserRole::Supervisor],
            self::ViewHistory => [UserRole::Supervisor, UserRole::InfectionControl, UserRole::Admin],
            self::ManagePrograms, self::ManageSystem => [UserRole::Admin],
            self::ApprovePrograms => [UserRole::InfectionControl],
            self::ViewDashboard => [UserRole::Supervisor, UserRole::InfectionControl, UserRole::Executive],
            self::ExportDashboard => [UserRole::Supervisor, UserRole::Executive],
            self::RequestLinen => [UserRole::Ward],
            self::ViewStock => [UserRole::Staff, UserRole::Supervisor, UserRole::Executive],
        };
    }

    public function isGrantedTo(UserRole $role): bool
    {
        return in_array($role, $this->roles(), true);
    }
}

<?php

declare(strict_types=1);

use LibreBooking\Domain\Attribute\AccessContext;
use LibreBooking\Domain\Attribute\AttributeSubject;

/**
 * Where a reservation's attributes apply and who may edit them, for the
 * save paths and CustomAttributeValidationRule alike.
 */
class ReservationAttributeAccess
{
    /**
     * @var array<int, list<int>> by owner id
     */
    private array $groupIds = [];

    public function __construct(private readonly IUserRepository $userRepository)
    {
    }

    /**
     * The owner with their groups and every booked resource, with their types and schedules.
     */
    public function Subject(ReservationSeries $series): AttributeSubject
    {
        $ownerId = (int) $series->UserId();
        $this->groupIds[$ownerId] ??= UserGroup::Ids(groups: $this->userRepository->LoadGroups($ownerId));

        return self::SeriesSubject(series: $series, ownerGroupIds: $this->groupIds[$ownerId]);
    }

    /**
     * @param int[] $ownerGroupIds
     */
    public static function SeriesSubject(ReservationSeries $series, array $ownerGroupIds): AttributeSubject
    {
        $resources = $series->AllResources();

        return AttributeSubject::forReservation(
            ownerId: (int) $series->UserId(),
            resourceIds: array_map(callback: static fn (BookableResource $resource): int => (int) $resource->GetId(), array: $resources),
            resourceTypeIds: array_values(array_map(
                callback: static fn (BookableResource $resource): int => (int) $resource->GetResourceTypeId(),
                array: array_filter(array: $resources, callback: static fn (BookableResource $resource): bool => !empty($resource->GetResourceTypeId())),
            )),
            scheduleIds: array_map(callback: static fn (BookableResource $resource): int => (int) $resource->GetScheduleId(), array: $resources),
            ownerGroupIds: $ownerGroupIds,
        );
    }

    /**
     * The booker is the owner or may book for the owner: earlier rules reject
     * anyone else. The booker is an admin when the booking context allows
     * admin privileges and the booker is admin for the owner or resource
     * admin of a booked resource.
     */
    public function Access(ReservationSeries $series): AccessContext
    {
        $user = $this->userRepository->LoadById($series->UserId());
        $bookedBy = $this->userRepository->LoadById($series->BookedBy()->UserId);
        // Repository roles must not restore privileges removed from the booking context.
        $isAdminUser = false;
        if ($series->BookedBy()->AllowAdminPrivileges) {
            $isAdminUser = $bookedBy->IsAdminFor($user)
                || $bookedBy->IsResourceAdminForOneOf($series->AllResources());
        }

        return new AccessContext(isOwner: true, isAdmin: $isAdminUser);
    }
}

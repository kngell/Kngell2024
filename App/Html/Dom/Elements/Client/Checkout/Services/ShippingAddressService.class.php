<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

/**
 * @extends AbstractSingleEntityService<UserAddress>
 */
final class ShippingAddressService extends AbstractSingleEntityService
{
    public function __construct(
        private readonly UserAddressModel $model,
        EntityCacheFactory $factory,
        private readonly UserContext $userContext,
        private readonly ResponsiveImageBuilder $images,
        ?LoggerInterface $logger = null,
    ) {
        parent::__construct($factory->create(EntityKey::USER_ADDRESS), $logger);
    }

    public function getUserAddress(): ?UserAddressResponse
    {
        $user = $this->userContext->currentUser();
        if ($user === null) {
            return null;
        }

        $response = $this->get((string) $user->getUserId());

        return $response instanceof UserAddressResponse ? $response : null;
    }

    #[Override]
    public function getDefaultResponse(): UserAddressResponse
    {
        return new UserAddressResponse(
            image: $this->images->default(),
            userAddress: null,
            isDefault: true,
        );
    }

    #[Override]
    protected function fetchEntityFromDb(string $id): ?Entity
    {
        $conditions = array_merge(
            ['user_id', $id],
            [ConditionListMode::MODE_FRONTEND->value => true],
        );
        $result = $this->model->one($conditions);
        return $result->isSuccess() ? $result->asClass() : null;
    }

    #[Override]
    protected function fetchEntityByIdFromDb(string $id): ?Entity
    {
        return $this->fetchEntityFromDb($id);
    }

    #[Override]
    protected function createResponse(Entity $entity): UserAddressResponse
    {
        return new UserAddressResponse(
            image: [],
            userAddress: $entity instanceof UserAddress ? $entity : null,
            isDefault: false,
        );
    }
}
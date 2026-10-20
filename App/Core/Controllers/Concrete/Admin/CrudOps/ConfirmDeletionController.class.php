<?php

declare(strict_types=1);

final class ConfirmDeletionController extends AbstractConfirmDeletionController
{
    use ResolvesEntityContextTrait;
    use HandlesControllerErrorsTrait;

    private ?DeleteValidatorInterface $currentValidator = null;

    public function __construct(
        private readonly EntityServiceFactory $entityFactory,
        private readonly EntityMetaRegistry $metaRegistry,
        private readonly EntityRoutes $routes,
        private readonly ConfirmDeletionModalBuilder $modalBuilder,
        ConfirmDeletionFormConfigFactory $factory,
        FormCreatorService $frm,
    ) {
        parent::__construct($frm, $factory);
    }

    #[Override]
    public function confirm(): Response
    {
        try {
            $this->autoDetectAndSetEntity();
            return parent::confirm();
        } catch (Throwable $e) {
            return $this->handleError(
                e: $e,
                operation: 'confirm',
                rewritePhrases: ['No CRUD config', 'Entity not set'],
            );
        }
    }

    #[Override]
    public function cancel(): Response
    {
        try {
            $this->autoDetectAndSetEntity();
            return parent::cancel();
        } catch (Throwable $e) {
            return $this->handleError(
                e: $e,
                operation: 'cancel',
                rewritePhrases: ['No CRUD config', 'Entity not set'],
            );
        }
    }

    #[Override]
    protected function getValidator(): AbstractDeleteValidator
    {
        if ($this->currentValidator === null) {
            $this->ensureConfigLoaded();
            $this->currentValidator = $this->entityFactory->createDeleteValidator(
                $this->currentEntityKey->value,
            );
        }
        return $this->currentValidator;
    }

    #[Override]
    protected function entityClass(): ?string
    {
        $this->ensureConfigLoaded();
        return $this->currentMeta->entityClass;
    }

    #[Override]
    protected function getLabel(): string
    {
        $this->ensureConfigLoaded();
        return $this->currentMeta->displayName;
    }

    #[Override]
    protected function getConfirmRedirectUrl(array $id): string
    {
        $this->ensureConfigLoaded();
        $idValue = (string) $id['value'];

        return $this->routes->editUrl(
            $this->currentEntityKey,
            (int) $idValue,
            $this->blockType,
        );
    }

    #[Override]
    protected function createDeletionDecorator(array $data): object
    {
        $this->ensureConfigLoaded();

        $id = (string) ($data['id']['value'] ?? '');

        $dto = ConfirmDeletionDTO::fromFlashData(
            flashData:   $data,
            label:       $this->getLabel(),
            deleteRoute: $this->routes->deleteUrl($this->currentEntityKey, $this->blockType),
            cancelRoute: $this->routes->cancelDeletionUrl($this->currentEntityKey, $this->blockType, $id),
            isVisible:   false,
            blockType:   $this->blockType?->value,
        );

        $this->modalBuilder->setDto($dto);

        return $this->decorate(
            FormDecorator::class,
            $this,
            [
                'modalBuilder' => $this->modalBuilder,
                'formValues' => $dto->toFormValues(),
                'action' => $this->routes->deleteUrl($this->currentEntityKey, $this->blockType),
                'factory' => $this->factory,
            ],
        );
    }

    #[Override]
    protected function getEntityKeyfield(): ?string
    {
        return $this->getValidator()->getEntityKeyfield();
    }

    protected function onEntityResolved(): void
    {
        $this->currentValidator = null;
    }
}
export default class DropzonePlugin {
  constructor(form, config, manager) {
    this.form = form;
    this.config = config;
    this.manager = manager;
    this.instances = [];
  }

  async init() {
    try {
      const DropzoneFactory = (
        await import(
          /* webpackChunkName: "js/lazyload/dropzone/DropzoneFactory" */
          "js/components/dropzone/DropzoneFactory"
        )
      ).default;

      // Wait for DOM
      await new Promise((resolve) => setTimeout(resolve, 200));

      const dropzoneElements = document.querySelectorAll(".upload-single, .upload-multiple");
      const elementsWithFiles = Array.from(dropzoneElements).map((element) => {
        const existingFiles = this._getExistingFilesFromDropzone(element);
        return { element, existingFiles };
      });

      this.instances = [];

      for (const { element, existingFiles } of elementsWithFiles) {
        if (!element.__dropzoneInstance) {
          const instance = await DropzoneFactory.init(element, {
            files: existingFiles,
            ...this.config.dropzoneConfig
          });
          if (instance) {
            element.__dropzoneInstance = instance;
            this.instances.push(instance);
          }
        }
      }

      // Retry logic for delayed rendering
      if (this.instances.length === 0 && dropzoneElements.length > 0) {
        await new Promise((resolve) => setTimeout(resolve, 500));
        for (const { element, existingFiles } of elementsWithFiles) {
          if (!element.__dropzoneInstance) {
            const instance = await DropzoneFactory.init(element, {
              files: existingFiles,
              ...this.config.dropzoneConfig
            });
            if (instance) {
              element.__dropzoneInstance = instance;
              this.instances.push(instance);
            }
          }
        }
      }

      this.manager.logger.debug(
        `DropzonePlugin initialized with ${this.instances.length} instances`
      );
      return this;
    } catch (error) {
      this.manager.logger.error("DropzonePlugin initialization failed:", error);
      return this;
    }
  }

  _getExistingFilesFromDropzone(element) {
    const files = [];
    const input = element.querySelector('input[type="hidden"]');

    if (input && input.value) {
      files.push({
        path: input.value,
        name: input.value.split("/").pop(),
        size: 0,
        existing: true
      });
    }

    const className = element.className.split(" ")[0];
    const previewImg = element.querySelector(`.${className}__preview img`);
    if (previewImg && previewImg.src && !files.length) {
      files.push({
        path: previewImg.src,
        name: previewImg.src.split("/").pop(),
        size: 0,
        existing: true
      });
    }

    return files;
  }

  onFormSuccess(result, context) {
    if (this.config.resetOnSuccess && result.operation === "insert") {
      this.instances.forEach((dz) => dz.reset?.());
    }
  }

  destroy() {
    this.instances.forEach((d) => {
      if (d.destroy) {
        d.destroy();
      }
      if (d.element) {
        delete d.element.__dropzoneInstance;
      }
    });
    this.instances = [];
  }
}

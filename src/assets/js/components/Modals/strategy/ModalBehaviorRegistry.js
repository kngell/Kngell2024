export const LIFECYCLE = Object.freeze({
  INTERACTIVE: {
    closeOnSuccess: true,
    closeOnError: false,
    stayOpenOnError: true
  },
  PREFLIGHT: {
    closeOnSuccess: true,
    closeOnError: true,
    stayOpenOnError: false,
    closeOnAction: true
  },
  PASSIVE: {
    closeOnSuccess: false,
    closeOnError: false,
    stayOpenOnError: false,
    closeOnAction: true
  }
});

export const CHANNELS = Object.freeze({
  INLINE_AND_TOAST: Object.freeze({
    showToastOnSuccess: true,
    showToastOnError: true,
    showInlineErrors: true,
    defaultSuccessKind: "queued", // success → queue → flush on close → page
    defaultErrorKind: "inline-flash", // error → inline in modal, immediate
    defaultPlacement: "before-form",
    queueUntilFlush: false
  }),

  INLINE_PRIMARY: Object.freeze({
    showToastOnSuccess: true,
    showToastOnError: false,
    showInlineErrors: true,
    defaultSuccessKind: "queued",
    defaultErrorKind: "inline-flash",
    defaultPlacement: "before-table",
    queueUntilFlush: false
  }),

  PAGE_LEVEL: Object.freeze({
    showToastOnSuccess: true,
    showToastOnError: true,
    showInlineErrors: false,
    defaultKind: "inline-flash",
    defaultPlacement: "before-table",
    queueUntilFlush: true
  }),

  SILENT: Object.freeze({
    showToastOnSuccess: false,
    showToastOnError: false,
    showInlineErrors: false,
    defaultKind: "silent"
  })
});

export const NAVIGATION = Object.freeze({
  NONE: { redirectOnSuccess: false, redirectOnError: false },
  ON_SUCCESS: { redirectOnSuccess: true, redirectOnError: false }
});

export const BEHAVIORS = Object.freeze({
  form: {
    ...LIFECYCLE.INTERACTIVE,
    ...CHANNELS.INLINE_AND_TOAST,
    ...NAVIGATION.NONE
  },
  auth: {
    ...LIFECYCLE.INTERACTIVE,
    ...CHANNELS.INLINE_AND_TOAST,
    ...NAVIGATION.ON_SUCCESS,
    showToastOnSuccess: false
  },
  confirmation: {
    ...LIFECYCLE.PREFLIGHT,
    ...CHANNELS.PAGE_LEVEL,
    ...NAVIGATION.NONE
  },
  info: {
    ...LIFECYCLE.PASSIVE,
    ...CHANNELS.SILENT,
    ...NAVIGATION.NONE
  }
});

const DEFAULT_BEHAVIOR = BEHAVIORS.form;

export function getModalBehavior(modalType) {
  return BEHAVIORS[modalType] || DEFAULT_BEHAVIOR;
}

export function registerModalBehavior(modalType, behavior) {
  BEHAVIORS[modalType] = { ...DEFAULT_BEHAVIOR, ...behavior };
}

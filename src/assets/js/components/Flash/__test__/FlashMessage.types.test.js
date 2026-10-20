import { MessageType } from "js/core/feedback/FeedbackEnums";
import { TYPE_TO_CLASS, TYPE_TO_ICON } from "js/components/Flash/FlashContants";

describe("FlashMessage type maps", () => {
  // Import the maps via a small export, or re-export them from FlashMessage.js
  // for testability. If they're not exported, add `export { TYPE_TO_CLASS, TYPE_TO_ICON }`.

  it("TYPE_TO_CLASS covers every MessageType", () => {
    Object.values(MessageType).forEach((type) => {
      expect(TYPE_TO_CLASS).toHaveProperty(type);
    });
  });

  it("TYPE_TO_ICON covers every MessageType", () => {
    Object.values(MessageType).forEach((type) => {
      expect(TYPE_TO_ICON).toHaveProperty(type);
    });
  });
});

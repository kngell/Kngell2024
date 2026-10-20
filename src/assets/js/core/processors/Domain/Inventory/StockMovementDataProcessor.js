import BrowserLogger from "js/core/utils/logger";

const logger = new BrowserLogger("StockMovementDataProcessor");

/**
 * Domain processor for stock-movement forms.
 *
 * The DOM produces a movements container with a mix of committed rows
 * (numeric keys: 0, 1, 2, ...) and a draft "add" slot (key: "add").
 * The "add" slot is a client-side UI construct — it exists so the user
 * can compose the next movement before committing it. It is not part of
 * the movements collection the server should receive.
 *
 * This processor strips the "add" slot from the movements container,
 * leaving only the numeric-keyed committed rows. It runs after the
 * validation phase and before serialization.
 */
export default class StockMovementDataProcessor {
  /**
   * @param {Object} tree  The form data tree produced by FormDataProcessor.
   * @returns {Object}     The same tree, with movements.add removed.
   */
  process(tree) {
    if (!tree || typeof tree !== "object") return tree;

    const movements = tree.movements;
    if (!movements || typeof movements !== "object" || Array.isArray(movements)) {
      return tree;
    }

    if (!Object.prototype.hasOwnProperty.call(movements, "add")) {
      return tree;
    }

    const { add, ...committed } = movements;
    tree.movements = committed;

    logger.debug("Stripped draft add slot from movements", {
      committedCount: Object.keys(committed).length
    });

    return tree;
  }
}

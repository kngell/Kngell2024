import RequiredValidator from "js/core/validation/Validators/RequiredValidator";
import MinValidator from "js/core/validation/Validators/MinValidator";
import MaxValidator from "js/core/validation/Validators/MaxValidator";
import PatternValidator from "js/core/validation/Validators/PatternValidator";
import NumericValidator from "js/core/validation/Validators/NumericValidator";
import RequiredIfValidator from "js/core/validation/Validators/RequiredIfValidator";
import MinValueValidator from "js/core/validation/Validators/MinValueValidator";
import MaxValueValidator from "js/core/validation/Validators/MaxValueValidator";
import LteValidator from "js/core/validation/Validators/LteValidator";
import GteValidator from "js/core/validation/Validators/GteValidator";
import ArrayValidator from "js/core/validation/Validators/ArrayValidator";
import MaxItemsValidator from "js/core/validation/Validators/MaxItemsValidator";
import ItemsValidator from "js/core/validation/Validators/ItemsValidator";
import FileSizeValidator from "js/core/validation/Validators/FileSizeValidator";
import UploadLimitValidator from "js/core/validation/Validators/UploadLimitValidator";
import PostLimitValidator from "js/core/validation/Validators/PostLimitValidator";
import MaxFilesValidator from "js/core/validation/Validators/MaxFilesValidator";
import MimesValidator from "js/core/validation/Validators/MimesValidator";
import UniqueInArrayValidator from "js/core/validation/Validators/UniqueInArrayValidator";
import IntegerValidator from "js/core/validation/Validators/IntegerValidator";
import RequiredCheckedValidator from "js/core/validation/Validators/RequiredCheckedValidator";
import DecimalValidator from "js/core/validation/Validators/DecimalValidator";
// ✅ New validators
import StringValidator from "js/core/validation/Validators/StringValidator";
import BooleanValidator from "js/core/validation/Validators/BooleanValidator";
import AcceptedValidator from "js/core/validation/Validators/AcceptedValidator";
import InValidator from "js/core/validation/Validators/InValidator";
import SizeValidator from "js/core/validation/Validators/SizeValidator";
import EmailValidator from "js/core/validation/Validators/EmailValidator";
import ListValidator from "js/core/validation/Validators/ListValidator";
import MapValidator from "js/core/validation/Validators/MapValidator";
import MinItemsValidator from "js/core/validation/Validators/MinItemsValidator";
import MinLengthValidator from "js/core/validation/Validators/MinLengthValidator";
import MaxLengthValidator from "js/core/validation/Validators/MaxLengthValidator";
import UrlValidator from "js/core/validation/Validators/UrlValidator";
import DateFormatValidator from "js/core/validation/Validators/DateFormatValidator";
import TimeValidator from "js/core/validation/Validators/TimeValidator";
import FutureDateValidator from "js/core/validation/Validators/FutureDateValidator";
import DateAfterValidator from "js/core/validation/Validators/DateAfterValidator";
// import BackDatingValidator from "js/core/validation/Validators/BackDatingValidator";

export default class ValidatorRegistry {
  static validators = {
    // Existing validators
    required: RequiredValidator,
    min: MinValidator,
    max: MaxValidator,
    pattern: PatternValidator,
    numeric: NumericValidator,
    required_if: RequiredIfValidator,
    min_value: MinValueValidator,
    max_value: MaxValueValidator,
    lte: LteValidator,
    gte: GteValidator,
    array: ArrayValidator,
    max_items: MaxItemsValidator,
    min_items: MinItemsValidator,
    min_length: MinLengthValidator,
    max_length: MaxLengthValidator,
    items: ItemsValidator,
    file_size: FileSizeValidator,
    upload_limit: UploadLimitValidator,
    post_limit: PostLimitValidator,
    max_files: MaxFilesValidator,
    mimes: MimesValidator,
    unique_in_array: UniqueInArrayValidator,
    integer: IntegerValidator,
    required_checked: RequiredCheckedValidator,
    decimal: DecimalValidator,
    url: UrlValidator,
    date_format: DateFormatValidator,
    future_date: FutureDateValidator,
    date_after_or_equal: DateAfterValidator,
    date_after: DateAfterValidator,
    // back_dating: BackDatingValidator,
    time: TimeValidator,
    string: StringValidator,
    boolean: BooleanValidator,
    accepted: AcceptedValidator,
    in: InValidator,
    size: SizeValidator,
    email: EmailValidator,
    map: MapValidator,
    list: ListValidator
  };

  static getValidator(ruleName) {
    return this.validators[ruleName] || null;
  }

  static registerValidator(ruleName, validatorClass) {
    this.validators[ruleName] = validatorClass;
  }

  static hasValidator(ruleName) {
    return ruleName in this.validators;
  }

  static getAllValidatorNames() {
    return Object.keys(this.validators);
  }
}

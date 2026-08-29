export default class RequestHandler {
  isSupported() {
    throw new Error("isSupported() must be implemented");
  }

  async request(options) {
    throw new Error("request() must be implemented");
  }

  getName() {
    throw new Error("getName() must be implemented");
  }
}

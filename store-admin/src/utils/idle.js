export default {
  install: (app, options = { timeout: 300000, callback: () => {} }) => {
    let timeoutId;
    let lastActivity = Date.now();
    const { timeout, callback } = options;

    // 重置计时器
    const resetTimer = () => {
      clearTimeout(timeoutId);
      lastActivity = Date.now();
      timeoutId = setTimeout(checkIdle, timeout);
    };

    // 检查是否处于闲置状态
    const checkIdle = () => {
      const now = Date.now();
      if (now - lastActivity >= timeout) {
        callback();
      } else {
        timeoutId = setTimeout(checkIdle, timeout - (now - lastActivity));
      }
    };

    // 定义全局指令 v-idle
    app.directive("idle", {
      mounted(el) {
        // 注册事件监听器
        const events = [
          "mousemove",
          "click",
          "keydown",
          "scroll",
          "touchstart",
        ];
        const handler = resetTimer;

        events.forEach((event) => document.addEventListener(event, handler));
        resetTimer(); // 初始化计时器

        // 保存事件监听器以便后续移除
        el._idleEvents = events;
        el._idleHandler = handler;
      },
      unmounted(el) {
        // 移除事件监听器
        const { _idleEvents, _idleHandler } = el;
        _idleEvents.forEach((event) =>
          document.removeEventListener(event, _idleHandler)
        );
        clearTimeout(timeoutId);
      },
    });
  },
};

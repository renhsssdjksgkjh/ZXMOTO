<template>
  <div class="drag-verify-container">
    <div :style="dragVerifyImgStyle">
      <img
        ref="checkImg"
        crossOrigin="anonymous"
        :src="imgsrc"
        @load="checkimgLoaded"
        style="width:100%"
        alt=""
      >
      <!-- <div
        class="refresh"
        v-if="showRefresh && !isPassing"
      >
        <i
          :class="refreshIcon"
          @click="refreshimg"
        ></i>
      </div> -->
      <div
        class="tips success"
        v-if="showTips && isPassing"
      >{{successTip}}</div>
      <div
        class="tips danger"
        v-if="showTips && !isPassing && showErrorTip"
      >{{failTip}}</div>
    </div>
    <div
      ref="dragVerify"
      class="drag_verify"
      :style="dragVerifyStyle"
      @mousemove="dragMoving"
      @mouseup="dragFinish"
      @mouseleave="dragFinish"
      @touchmove="dragMoving"
      @touchend="dragFinish"
    >
      <div
        class="dv_progress_bar"
        ref="progressBar"
        :style="progressBarStyle"
      >
        {{successMessage}}
      </div>
      <div
        class="dv_text"
        :style="textStyle"
        ref="message"
      >
        {{message}}
      </div>
      <div
        class="dv_handler dv_handler_bg"
        @mousedown="dragStart"
        @touchstart="dragStart"
        ref="handler"
        :style="handlerStyle"
      >
        <i :class="handlerIcon"></i>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, computed, watch, onMounted } from 'vue';

export default {
  name: "DragVerifyImgChip",
  props: {
    isPassing: {
      type: Boolean,
      default: false
    },
    width: {
      type: Number,
      default: 320
    },
    height: {
      type: Number,
      default: 40
    },
    text: {
      type: String,
      default: "请滑动到最右端完成验证"
    },
    successText: {
      type: String,
      default: "验证成功"
    },
    background: {
      type: String,
      default: "#eee"
    },
    progressBarBg: {
      type: String,
      default: "#76c61d"
    },
    completedBg: {
      type: String,
      default: "#76c61d"
    },
    circle: {
      type: Boolean,
      default: false
    },
    radius: {
      type: String,
      default: "4px"
    },
    handlerIcon: {
      type: String,
      default: "el-icon-d-arrow-right"
    },
    successIcon: {
      type: String,
      default: "el-icon-circle-check"
    },
    handlerBg: {
      type: String,
      default: "#fff"
    },
    textSize: {
      type: String,
      default: "14px"
    },
    textColor: {
      type: String,
      default: "#333"
    },
    imgsrc: {
      type: String
    },
    showRefresh: {
      type: Boolean,
      default: false
    },
    refreshIcon: {
      type: String
    },
    showTips: {
      type: Boolean,
      default: true
    },
    successTip: {
      type: String,
      default: "验证通过"
    },
    failTip: {
      type: String,
      default: "请滑动到最右端完成验证"
    },
    resetDelay: {
      type: Number,
      default: 200
    }
  },
  emits: ['update:isPassing', 'passfail', 'refresh', 'passcallback'],
  setup(props, { emit }) {
    const checkImg = ref(null);
    const dragVerify = ref(null);
    const progressBar = ref(null);
    const handler = ref(null);
    const message = ref(null);
    
    const isMoving = ref(false);
    const startX = ref(0);
    const currentX = ref(0);
    const showErrorTip = ref(false);
    const isKeep = ref(false);

    const handlerStyle = computed(() => ({
      width: props.height + "px",
      height: props.height + "px",
      background: props.handlerBg,
      left: '0px'
    }));

    const messageText = computed(() => props.isPassing ? "" : props.text);
    
    const successMessage = computed(() => props.isPassing ? props.successText : "");
    
    const dragVerifyStyle = computed(() => ({
      width: props.width + "px",
      height: props.height + "px",
      lineHeight: props.height + "px",
      background: props.background,
      borderRadius: props.circle ? props.height / 2 + "px" : props.radius
    }));
    
    const dragVerifyImgStyle = computed(() => ({
      width: props.width + "px",
      position: "relative",
      overflow: "hidden"
    }));
    
    const progressBarStyle = computed(() => ({
      background: props.progressBarBg,
      height: props.height + "px",
      borderRadius: props.circle
        ? props.height / 2 + "px 0 0 " + props.height / 2 + "px"
        : props.radius,
      width: '0px'
    }));
    
    const textStyle = computed(() => ({
      height: props.height + "px",
      width: props.width + "px",
      fontSize: props.textSize
    }));

    const resetHandlerPosition = () => {
      if (handler.value) {
        handler.value.style.left = "0px";
      }
      if (progressBar.value) {
        progressBar.value.style.width = "0px";
      }
    };

    const dragStart = (e) => {
      if (!props.isPassing) {
        isMoving.value = true;
        startX.value = e.type === 'mousedown' ? e.clientX : e.touches[0].clientX;
        if (handler.value) {
          currentX.value = parseInt(handler.value.style.left || '0', 10);
        }
      }
      e.preventDefault();
    };

    const dragMoving = (e) => {
      if (isMoving.value && !props.isPassing) {
        const clientX = e.type === 'mousemove' ? e.clientX : e.touches[0].clientX;
        const moveX = clientX - startX.value;
        let newX = currentX.value + moveX;
        const maxX = props.width - props.height;
        newX = Math.max(0, Math.min(newX, maxX));
        
        if (handler.value) {
          handler.value.style.left = newX + "px";
        }
        if (progressBar.value) {
          progressBar.value.style.width = newX + "px";
        }
      }
      e.preventDefault();
    };

    const dragFinish = (e) => {
      if (isMoving.value && !props.isPassing) {
        isMoving.value = false;
        if (handler.value) {
          const currentLeft = parseInt(handler.value.style.left || '0', 10);
          const maxX = props.width - props.height;
          
          if (currentLeft >= maxX - 5) {
            passVerify();
          } else {
            showErrorTip.value = true;
            emit("passfail");
            resetHandlerPosition();
          }
        }
      }
    };

    const passVerify = () => {
      emit("update:isPassing", true);
      
      const maxX = props.width - props.height;
      
      if (handler.value) {
        handler.value.style.left = maxX + "px";
      }
      if (progressBar.value) {
        progressBar.value.style.width = props.width + "px";
      }
      
      if (handler.value && handler.value.children[0]) {
        handler.value.children[0].className = props.successIcon;
      }
      if (progressBar.value) {
        progressBar.value.style.background = props.completedBg;
      }
      // if (message.value) {
      //   message.value.style["-webkit-text-fill-color"] = "unset";
      //   message.value.style.animation = "slidetounlock2 0s infinite";
      // }

      setTimeout(() => {
        isKeep.value = false;
        reset();
        emit("passcallback")
      }, 300);
    };

    const reset = () => {
      emit("update:isPassing", false);
      isMoving.value = false;
      showErrorTip.value = false;
      resetHandlerPosition();
      
      if (handler.value && handler.value.children[0]) {
        handler.value.children[0].className = props.handlerIcon;
      }
      
      if (progressBar.value) {
        progressBar.value.style.background = props.progressBarBg;
      }
      // if (message.value) {
      //   message.value.style["-webkit-text-fill-color"] = "transparent";
      //   message.value.style.animation = "slidetounlock 0s infinite";
      // }
    };

    const refreshimg = () => {
      emit("refresh");
    };

    const checkimgLoaded = () => {
      console.log("图片加载完成");
    };

    onMounted(() => {
      if (dragVerify.value) {
        dragVerify.value.style.setProperty("--textColor", props.textColor);
        dragVerify.value.style.setProperty("--width", Math.floor(props.width / 2) + "px");
        dragVerify.value.style.setProperty("--pwidth", -Math.floor(props.width / 2) + "px");
        resetHandlerPosition();
      }
    });

    watch(() => props.imgsrc, () => {
      reset();
    });

    return {
      checkImg,
      dragVerify,
      progressBar,
      handler,
      message,
      isMoving,
      startX,
      currentX,
      showErrorTip,
      isKeep,
      handlerStyle,
      message: messageText,
      successMessage,
      dragVerifyStyle,
      dragVerifyImgStyle,
      progressBarStyle,
      textStyle,
      resetHandlerPosition,
      dragStart,
      dragMoving,
      dragFinish,
      passVerify,
      reset,
      refreshimg,
      checkimgLoaded
    };
  }
};
</script>

<style scoped>
.drag-verify-container {
  position: relative;
  line-height: 0;
  user-select: none;
}

.drag_verify {
  position: relative;
  background-color: #e8e8e8;
  text-align: center;
  overflow: hidden;
  border-radius: 4px;
  margin-top: 10px;
}

.drag_verify .dv_handler {
  position: absolute;
  top: 0;
  left: 0;
  cursor: grab;
  z-index: 10;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
  transition: left 0.3s ease;
}

.drag_verify .dv_handler:active {
  cursor: grabbing;
}

.drag_verify .dv_progress_bar {
  position: absolute;
  height: 100%;
  width: 0;
  transition: width 0.3s ease;
}

.drag_verify .dv_text {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  color: transparent;
  background: linear-gradient(
    to right,
    var(--textColor) 0%,
    var(--textColor) 40%,
    #fff 50%,
    var(--textColor) 60%,
    var(--textColor) 100%
  );
  -webkit-background-clip: text;
  background-clip: text;
  -webkit-text-fill-color: transparent;
  animation: slidetounlock 2s infinite;
  display: flex;
  align-items: center;
  justify-content: center;
}

.refresh {
  position: absolute;
  right: 10px;
  top: 10px;
  cursor: pointer;
  font-size: 20px;
  z-index: 200;
  color: #666;
  background: rgba(255, 255, 255, 0.8);
  width: 30px;
  height: 30px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
}

.tips {
  position: absolute;
  bottom: 0;
  left: 0;
  width: 100%;
  height: 30px;
  line-height: 30px;
  text-align: center;
  font-size: 14px;
  z-index: 200;
}

.tips.success {
  background: rgba(76, 175, 80, 0.7);
  color: white;
}

.tips.danger {
  background: rgba(244, 67, 54, 0.7);
  color: white;
}
</style>

<style>
.drag_verify .dv_handler {
  transition: none !important;  /* 移除动画 */
}
.drag_verify .dv_progress_bar {
  transition: none !important;  /* 移除动画 */
}
@keyframes slidetounlock {
  0% {
    background-position: var(--pwidth) 0;
  }
  100% {
    background-position: var(--width) 0;
  }
}

@keyframes slidetounlock2 {
  0% {
    background-position: var(--pwidth) 0;
  }
  100% {
    background-position: var(--pwidth) 0;
  }
}

</style>
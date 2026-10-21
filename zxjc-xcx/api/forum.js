import request from "@/api/index.js";

// 查询论坛信息列表
export const forumList = function (data) {
  return request.request({
    url: "/forum/getForumList",
    method: "post",
    data,
  });
};

// 切换点赞
export const switchLike = function (data) {
  return request.request({
    url: "/forum/switchLike",
    method: "post",
    data,
  });
};

// 发表帖子
export const addArticle = function (data) {
  return request.request({
    url: "/forum/createArticle",
    method: "post",
    data,
  });
};

// 评论
export const addComment = function (data) {
  return request.request({
    url: "/forum/createCommentByCid",
    method: "post",
    data,
  });
};

// 举报投诉
export const addFeedback = function (data) {
  return request.request({
    url: "/forum/feedback",
    method: "post",
    data,
  });
};

// 查询文章评论列表
export const commentList = function (data) {
  return request.request({
    url: "/forum/getCommentListByCid",
    method: "post",
    data,
  });
};

// 搜索帖子
export const searchArticle = function (data) {
  return request.request({
    url: "/forum/searchArticle",
    method: "post",
    data,
  });
};

// 获取用户已发布的所有帖子列表
export const userArticleList = function (data) {
  return request.request({
    url: "/forum/getMyArticleList",
    method: "post",
    data,
  });
};

// 删除用户已发布的帖子或评论
export const delArticleOrComment = function (data) {
  return request.request({
    url: "/forum/deleteMyArticle",
    method: "post",
    data,
  });
};

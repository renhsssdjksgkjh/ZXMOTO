import request from "@/api/index";

// 论坛信息列表
export function forumList(data) {
  return request({
    url: "admin.forum/getForumListByAdmin",
    method: "post",
    data,
  });
}

// 单条文章评论列表
export function commentList(data) {
  return request({
    url: "admin.forum/getCommentListByCid",
    method: "post",
    data,
  });
}

// 删除文章
export function forumDel(data) {
  return request({
    url: "admin.forum/deleteArticle",
    method: "post",
    data,
  });
}

// 删除单条评论
export function commentDel(data) {
  return request({
    url: "admin.forum/deleteComment",
    method: "post",
    data,
  });
}

// 搜索文章
export function forumSearch(data) {
  return request({
    url: "admin.forum/searchArticle",
    method: "post",
    data,
  });
}

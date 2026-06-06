// 提示词管理器 - 后台服务脚本
// 处理快捷键命令和其他后台任务

// 监听快捷键命令
chrome.commands.onCommand.addListener((command) => {
  if (command === '_execute_action') {
    // 打开插件弹窗
    chrome.action.openPopup()
  } else if (command === 'quick-add') {
    // 一键添加提示词 - 打开一个新窗口
    chrome.windows.create({
      url: 'quick-add.html',
      type: 'popup',
      width: 500,
      height: 600,
      focused: true
    })
  }
})

// 监听安装或更新事件
chrome.runtime.onInstalled.addListener((details) => {
  if (details.reason === 'install') {
    // 首次安装
    console.log('提示词管理器已安装')
  } else if (details.reason === 'update') {
    // 更新版本
    console.log('提示词管理器已更新到新版本')
  }
})

// 监听消息
chrome.runtime.onMessage.addListener((request, sender, sendResponse) => {
  if (request.type === 'GET_SETTINGS') {
    chrome.storage.local.get(['prompt_manager_settings'], (result) => {
      sendResponse(result.prompt_manager_settings || {})
    })
    return true
  }

  if (request.type === 'SAVE_SETTINGS') {
    chrome.storage.local.set({ prompt_manager_settings: request.settings }, () => {
      sendResponse({ success: true })
    })
    return true
  }
})

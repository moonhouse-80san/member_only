<?php

namespace Rhymix\Modules\Member_Only\Models;

use Rhymix\Framework\Session;

/**
 * MemberOnly approval model. (post_approval 애드온 통합)
 *
 * 지정한 회원그룹이 대상 게시판에 쓴 새 글을 비밀글(SECRET) 또는 비공개(PRIVATE)로 저장하고,
 * 글 수정 시에는 원래 상태를 유지시켜 상태 변경(공개 승인)은 관리자·게시판 관리자만 할 수 있게 한다.
 */
class Approval {

  /**
   * 현재 사용자가 이 게시판에서 승인 대상인지 확인한다.
   * 관리자와 해당 게시판 관리자는 제외. 대상 그룹과 '비로그인'을 모두 비워 두면 비회원을 포함한 모든 사용자가 대상.
   * '비로그인'만 선택하면 비회원만, 그룹도 함께 선택하면 비회원과 해당 그룹 회원이 대상.
   *
   * @param int $moduleSrl
   * @param object $config
   * @return bool
   */
  public static function isTarget($moduleSrl, $config) {
    if (Session::isAdmin()) {
      return false;
    }
    $moduleInfo = self::_getScopedModule($moduleSrl, $config);
    if (!$moduleInfo) {
      return false;
    }

    $selectAll = !$config->approval_group_srls && $config->approval_guest !== 'Y';
    if (!Session::isMember()) {
      return $selectAll || $config->approval_guest === 'Y';
    }
    $memberInfo = Session::getMemberInfo();
    if (!empty(\ModuleModel::getGrant($moduleInfo, $memberInfo)->manager)) {
      return false;
    }
    if ($selectAll) {
      return true;
    }
    return (bool)array_intersect($config->approval_group_srls, array_keys($memberInfo->group_list ?: []));
  }

  /**
   * 현재 사용자가 이 게시판의 승인 권한자(관리자 또는 게시판 관리자)인지 확인한다.
   *
   * @param int $moduleSrl
   * @param object $config
   * @return bool
   */
  public static function isApprover($moduleSrl, $config) {
    $moduleInfo = self::_getScopedModule($moduleSrl, $config);
    if (!$moduleInfo || !Session::isMember()) {
      return false;
    }
    return Session::isAdmin() || !empty(\ModuleModel::getGrant($moduleInfo, Session::getMemberInfo())->manager);
  }

  /**
   * 게시글 승인을 쓰고 있고, 적용 대상 게시판이면 그 게시판 정보를 반환한다. 아니면 null.
   *
   * @param int $moduleSrl
   * @param object $config
   * @return object|null
   */
  private static function _getScopedModule($moduleSrl, $config) {
    if ($config->approval_use !== 'Y') {
      return null;
    }
    $moduleInfo = \ModuleModel::getModuleInfoByModuleSrl((int)$moduleSrl);
    if (!$moduleInfo || $moduleInfo->module !== 'board') {
      return null;
    }
    if ($config->approval_module_srls && !in_array((int)$moduleSrl, $config->approval_module_srls, true)) {
      return null;
    }
    return $moduleInfo;
  }

  /**
   * 목록·본문에서 비밀글 제목을 가려야 하는지 확인한다.
   * 작성자 본인, 관리자, 게시판 관리자, 비밀번호로 열람 허가를 받은 경우는 isGranted()가 참이라 가리지 않는다.
   *
   * @param \DocumentItem $oDocument
   * @param object $config
   * @return bool
   */
  public static function shouldMaskTitle($oDocument, $config) {
    if ($config->approval_use !== 'Y' || $config->approval_mask_title !== 'Y' || !$oDocument->isSecret()) {
      return false;
    }
    if ($config->approval_module_srls && !in_array((int)$oDocument->get('module_srl'), $config->approval_module_srls, true)) {
      return false;
    }
    return !$oDocument->isGranted();
  }
}

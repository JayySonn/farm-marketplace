package com.nongsan.repository;

import com.nongsan.entity.ThongBao;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public interface ThongBaoRepository extends JpaRepository<ThongBao, Integer> {
    List<ThongBao> findByMaNDOrderByNgayTaoDesc(Integer maND);
    long countByMaNDAndTrangThaiDoc(Integer maND, Integer trangThaiDoc);
    List<ThongBao> findAllByOrderByNgayTaoDesc();
}

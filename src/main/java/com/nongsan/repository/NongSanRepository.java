package com.nongsan.repository;

import com.nongsan.entity.NongSan;
import jakarta.persistence.LockModeType;
import org.springframework.data.domain.Page;
import org.springframework.data.domain.Pageable;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;
import org.springframework.stereotype.Repository;
import org.springframework.data.jpa.repository.Lock;

import java.math.BigDecimal;
import java.util.List;
import java.util.Optional;

@Repository
public interface NongSanRepository extends JpaRepository<NongSan, Integer> {

    @Lock(LockModeType.PESSIMISTIC_WRITE)
    @Query("SELECT n FROM NongSan n WHERE n.maNS = :maNS")
    java.util.Optional<NongSan> findByIdForUpdate(@Param("maNS") Integer maNS);

    @Query(value = "SELECT n FROM NongSan n LEFT JOIN FETCH n.nongDan LEFT JOIN FETCH n.danhMuc " +
           "WHERE n.trangThaiDuyet = 1 AND n.soLuongTon > 0 " +
           "AND (:search IS NULL OR LOWER(n.tenNS) LIKE LOWER(CONCAT('%', :search, '%'))) " +
           "AND (:maDM IS NULL OR n.danhMuc.maDM = :maDM) " +
           "AND (:minGia IS NULL OR n.giaBan >= :minGia) " +
           "AND (:maxGia IS NULL OR n.giaBan <= :maxGia)",
           countQuery = "SELECT COUNT(n) FROM NongSan n WHERE n.trangThaiDuyet = 1 AND n.soLuongTon > 0 " +
           "AND (:search IS NULL OR LOWER(n.tenNS) LIKE LOWER(CONCAT('%', :search, '%'))) " +
           "AND (:maDM IS NULL OR n.danhMuc.maDM = :maDM) " +
           "AND (:minGia IS NULL OR n.giaBan >= :minGia) " +
           "AND (:maxGia IS NULL OR n.giaBan <= :maxGia)")
    Page<NongSan> findFilteredProducts(
            @Param("search") String search,
            @Param("maDM") Integer maDM,
            @Param("minGia") BigDecimal minGia,
            @Param("maxGia") BigDecimal maxGia,
            Pageable pageable
    );

    @Query("SELECT n FROM NongSan n LEFT JOIN FETCH n.nongDan LEFT JOIN FETCH n.danhMuc " +
           "WHERE n.trangThaiDuyet = 1 AND n.soLuongTon > 0 ORDER BY n.maNS DESC")
    List<NongSan> findTopApproved(Pageable pageable);

    @Query("SELECT n FROM NongSan n LEFT JOIN FETCH n.nongDan LEFT JOIN FETCH n.danhMuc " +
           "WHERE n.maNS IN :ids")
    List<NongSan> findAllByIdsWithNongDanAndDanhMuc(@Param("ids") List<Integer> ids);

    @Query("SELECT c.maNS FROM ChiTietDonHang c GROUP BY c.maNS ORDER BY SUM(c.soLuong) DESC")
    List<Integer> findTopBestSellerProductIds(Pageable pageable);

    List<NongSan> findByTrangThaiDuyet(Integer trangThaiDuyet);

    @Query("SELECT n FROM NongSan n LEFT JOIN FETCH n.nongDan LEFT JOIN FETCH n.danhMuc " +
           "WHERE n.trangThaiDuyet = :trangThaiDuyet")
    List<NongSan> findWithNongDanAndDanhMucByTrangThaiDuyet(
            @Param("trangThaiDuyet") Integer trangThaiDuyet);

    @Query("SELECT n FROM NongSan n LEFT JOIN FETCH n.nongDan LEFT JOIN FETCH n.danhMuc")
    List<NongSan> findAllWithNongDanAndDanhMuc();

    @Query("SELECT n FROM NongSan n LEFT JOIN FETCH n.nongDan LEFT JOIN FETCH n.danhMuc " +
           "WHERE n.maNS = :maNS")
    Optional<NongSan> findByIdWithNongDanAndDanhMuc(@Param("maNS") Integer maNS);

    long countByTrangThaiDuyet(Integer trangThaiDuyet);

    List<NongSan> findByNongDan_MaND(Integer maND);

    @Query("SELECT n FROM NongSan n LEFT JOIN FETCH n.nongDan LEFT JOIN FETCH n.danhMuc " +
           "WHERE n.nongDan.maND = :maND")
    List<NongSan> findByNongDanMaNDWithNongDanAndDanhMuc(@Param("maND") Integer maND);
}
